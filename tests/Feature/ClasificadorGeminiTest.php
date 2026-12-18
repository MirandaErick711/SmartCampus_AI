<?php

namespace Tests\Feature;

use App\Enums\Prioridad;
use App\Models\Area;
use App\Models\IaInteraccion;
use App\Models\Ubicacion;
use App\Services\ClasificadorIA;
use App\Services\IncidenciaService;
use Database\Seeders\CatalogoSeeder;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreaUsuarios;
use Tests\TestCase;

/** Gemini se simula con Http::fake: estas pruebas no gastan cuota ni necesitan internet. */
class ClasificadorGeminiTest extends TestCase
{
    use RefreshDatabase, CreaUsuarios;

    private const CLAVE = 'clave-de-prueba-123';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolSeeder::class, CatalogoSeeder::class]);
        Notification::fake();
        Storage::fake('local');
    }

    private function activarGemini(): void
    {
        config(['smartcampus.ia.proveedor' => 'gemini', 'smartcampus.ia.key' => self::CLAVE, 'smartcampus.ia.modelo' => 'gemini-test']);
    }

    private function respuesta(array $d): array
    {
        return [
            'candidates' => [['content' => ['parts' => [['text' => json_encode($d, JSON_UNESCAPED_UNICODE)]]]]],
            'usageMetadata' => ['promptTokenCount' => 120, 'candidatesTokenCount' => 40],
        ];
    }

    private function valida(array $extra = []): array
    {
        return $this->respuesta(array_merge([
            'categoria' => 'Infraestructura', 'subcategoria' => 'Instalaciones eléctricas', 'prioridad' => 'Crítica',
            'confianza' => 95, 'palabras_clave' => ['chispas', 'tablero'], 'objetos_visibles' => ['tablero'],
            'justificacion' => 'Riesgo eléctrico inmediato.',
        ], $extra));
    }

    private function png(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('foto.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='));
    }

    public function test_gemini_clasifica_y_registra_la_interaccion(): void
    {
        $this->activarGemini();
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response($this->valida(), 200)]);

        $r = app(ClasificadorIA::class)->analizar('Chispas en el tablero', 'Salen chispas del tablero y huele a quemado', false);

        $this->assertSame('Infraestructura', $r['categoria']);
        $this->assertSame(Prioridad::Critica, $r['prioridad']);
        $this->assertSame(95, $r['confianza']);
        $this->assertDatabaseHas('ia_interacciones', [
            'metodo' => 'gemini_texto', 'modelo' => 'gemini-test', 'exitosa' => true,
            'categoria' => 'Infraestructura', 'tokens_in' => 120, 'tokens_out' => 40,
        ]);
        $this->assertNotNull(IaInteraccion::first()->tiempo_ms);
        Http::assertSent(fn (Request $q) => $q->hasHeader('x-goog-api-key', self::CLAVE) && str_contains($q->url(), 'gemini-test:generateContent'));
    }

    public function test_no_envia_ni_guarda_datos_personales_ni_la_clave(): void
    {
        $this->activarGemini();
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response($this->valida(), 200)]);

        app(ClasificadorIA::class)->analizar('Proyector roto', 'Avisar a ana.lopez@gmail.com o al 987654321, el proyector no enciende', false);

        Http::assertSent(function (Request $q) {
            $texto = $q->data()['contents'][0]['parts'][0]['text'];

            return ! str_contains($texto, 'ana.lopez') && ! str_contains($texto, '987654321');
        });
        $fila = json_encode(IaInteraccion::first()->toArray(), JSON_UNESCAPED_UNICODE);
        $this->assertStringNotContainsString('ana.lopez', $fila);
        $this->assertStringNotContainsString('987654321', $fila);
        $this->assertStringNotContainsString(self::CLAVE, $fila);
    }

    public function test_con_foto_usa_el_metodo_multimodal(): void
    {
        $this->activarGemini();
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response($this->valida(), 200)]);

        $r = app(ClasificadorIA::class)->analizar('Chispas', 'Chispas en el tablero', true, '', '', '', $this->png());

        $this->assertSame(['tablero'], $r['objetos']);
        $this->assertDatabaseHas('ia_interacciones', ['metodo' => 'gemini_multimodal', 'con_imagen' => true]);
        Http::assertSent(fn (Request $q) => isset($q->data()['contents'][0]['parts'][1]['inline_data']['data']));
    }

    public function test_json_invalido_usa_reglas_como_respaldo_y_lo_registra(): void
    {
        $this->activarGemini();
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['candidates' => [['content' => ['parts' => [['text' => 'esto no es json']]]]]], 200)]);

        $r = app(ClasificadorIA::class)->analizar('Luminaria parpadea', 'El foco del aula parpadea', false);

        $this->assertSame('Infraestructura', $r['categoria']); // lo resolvieron las reglas
        $this->assertDatabaseHas('ia_interacciones', ['metodo' => 'gemini_texto', 'exitosa' => false, 'categoria' => null]);
        $this->assertNotNull(IaInteraccion::first()->error);
    }

    public function test_categoria_fuera_del_catalogo_se_rechaza(): void
    {
        $this->activarGemini();
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response($this->valida(['categoria' => 'Astronomía']), 200)]);

        app(ClasificadorIA::class)->analizar('Luminaria', 'El foco del aula parpadea', false);

        $this->assertDatabaseHas('ia_interacciones', ['exitosa' => false]);
    }

    public function test_error_http_usa_respaldo(): void
    {
        $this->activarGemini();
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['error' => ['status' => 'RESOURCE_EXHAUSTED']], 429)]);

        $r = app(ClasificadorIA::class)->analizar('Proyector', 'El proyector no enciende', false);

        $this->assertSame('Equipamiento', $r['categoria']);
        $this->assertDatabaseHas('ia_interacciones', ['exitosa' => false]);
        $this->assertStringContainsString('429', IaInteraccion::first()->error);
    }

    public function test_si_google_esta_saturado_reintenta_y_usa_un_modelo_de_respaldo(): void
    {
        $this->activarGemini();
        config(['smartcampus.ia.modelos_respaldo' => 'gemini-respaldo']);
        Http::fakeSequence('generativelanguage.googleapis.com/*')
            ->push(['error' => ['status' => 'UNAVAILABLE']], 503)
            ->push(['error' => ['status' => 'UNAVAILABLE']], 503)
            ->push($this->valida(), 200);

        $r = app(ClasificadorIA::class)->analizar('Chispas', 'Salen chispas del tablero', false);

        $this->assertSame('Infraestructura', $r['categoria']);
        $this->assertDatabaseHas('ia_interacciones', ['exitosa' => true, 'modelo' => 'gemini-respaldo']);
        Http::assertSentCount(3);
        $urls = [];
        Http::recorded(function ($req) use (&$urls) { $urls[] = $req->url(); return true; });
        $this->assertStringContainsString('/models/gemini-test:', $urls[0]);
        $this->assertStringContainsString('/models/gemini-test:', $urls[1]);
        $this->assertStringContainsString('/models/gemini-respaldo:', $urls[2]);
    }

    public function test_una_caida_breve_se_resuelve_con_un_reintento(): void
    {
        $this->activarGemini();
        Http::fakeSequence('generativelanguage.googleapis.com/*')
            ->push(['error' => ['status' => 'UNAVAILABLE']], 503)
            ->push($this->valida(), 200);

        app(ClasificadorIA::class)->analizar('Chispas', 'Salen chispas del tablero', false);

        $this->assertDatabaseHas('ia_interacciones', ['exitosa' => true, 'modelo' => 'gemini-test']);
        Http::assertSentCount(2);
    }

    public function test_sin_clave_o_con_proveedor_reglas_no_llama_a_gemini(): void
    {
        Http::fake();

        app(ClasificadorIA::class)->analizar('Proyector', 'El proyector no enciende', false);

        Http::assertNothingSent();
        $this->assertDatabaseHas('ia_interacciones', ['metodo' => 'reglas', 'exitosa' => true]);
    }

    public function test_al_crear_la_incidencia_se_vincula_la_interaccion(): void
    {
        $this->activarGemini();
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response($this->valida(), 200)]);
        $autor = $this->usuario('docente');

        $inc = app(IncidenciaService::class)->crear($autor, [
            'titulo'       => 'Chispas en el tablero',
            'descripcion'  => 'Salen chispas del tablero eléctrico del pasillo.',
            'ubicacion_id' => Ubicacion::orderBy('id')->first()->id,
            'area_id'      => Area::orderBy('id')->first()->id,
        ]);

        $this->assertSame($inc->id, IaInteraccion::first()->incidencia_id);
        $this->assertSame(Prioridad::Critica, $inc->prioridad);
        $this->assertSame(Prioridad::Critica, $inc->analisis->prioridad);
    }

    public function test_usa_la_configuracion_recomendada_para_gemini_3(): void
    {
        $this->activarGemini();
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response($this->valida(), 200)]);

        app(ClasificadorIA::class)->analizar('Chispas', 'Salen chispas del tablero', false);

        Http::assertSent(function (Request $q) {
            $cfg = $q->data()['generationConfig'];

            return ! array_key_exists('temperature', $cfg)                      // temperatura por defecto (1.0)
                && ($cfg['thinkingConfig']['thinkingLevel'] ?? null) === 'LOW'  // razonamiento bajo: rápido
                && in_array('Instalaciones eléctricas', $cfg['responseSchema']['properties']['subcategoria']['enum'], true);
        });
    }

    public function test_si_el_modelo_no_acepta_el_razonamiento_reintenta_sin_el(): void
    {
        $this->activarGemini();
        Http::fakeSequence('generativelanguage.googleapis.com/*')
            ->push(['error' => ['status' => 'INVALID_ARGUMENT']], 400)
            ->push($this->valida(), 200);

        $r = app(ClasificadorIA::class)->analizar('Chispas', 'Salen chispas del tablero', false);

        $this->assertSame('Infraestructura', $r['categoria']);
        $this->assertDatabaseHas('ia_interacciones', ['metodo' => 'gemini_texto', 'exitosa' => true]);
        Http::assertSentCount(2);
    }

    public function test_la_justificacion_explica_el_porque_de_la_clasificacion(): void
    {
        $this->activarGemini();
        $porque = 'El reporte menciona chispas y olor a quemado en el tablero del pasillo, señales de un cortocircuito '
            . 'que puede iniciar un incendio; por el riesgo inmediato para estudiantes y docentes la prioridad es crítica.';
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response($this->valida(['justificacion' => $porque]), 200)]);

        $r = app(ClasificadorIA::class)->analizar('Chispas', 'Salen chispas del tablero', false);

        $this->assertSame($porque, $r['justificacion']);
        $this->assertStringContainsString($porque, $r['explicacion'][0]);
        Http::assertSent(fn (Request $q) => str_contains($q->data()['systemInstruction']['parts'][0]['text'], 'entre 30 y 40 palabras'));
    }

    public function test_respuesta_cortada_por_tokens_usa_respaldo(): void
    {
        $this->activarGemini();
        $cortada = $this->valida();
        $cortada['candidates'][0]['finishReason'] = 'MAX_TOKENS';
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response($cortada, 200)]);

        app(ClasificadorIA::class)->analizar('Chispas', 'Salen chispas del tablero', false);

        $this->assertStringContainsString('límite de tokens', IaInteraccion::first()->error);
    }

    public function test_una_foto_grande_de_celular_se_reduce_y_si_se_envia(): void
    {
        $this->activarGemini();
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response($this->valida(), 200)]);

        // Foto de 4000x3000 (como la de un celular) que pesa entre 4 y 8 MB: antes no llegaba a Gemini.
        $img = imagecreatetruecolor(4000, 3000);
        for ($i = 0; $i < 1_500_000; $i++) {
            imagesetpixel($img, random_int(0, 3999), random_int(0, 2999), random_int(0, 0xFFFFFF));
        }
        ob_start();
        imagepng($img, null, 9);
        $png = (string) ob_get_clean();
        $this->assertGreaterThan(4_000_000, strlen($png));
        $this->assertLessThan(8_000_000, strlen($png));
        $foto = UploadedFile::fake()->createWithContent('celular.png', $png);

        app(ClasificadorIA::class)->analizar('Chispas', 'Chispas en el tablero', true, '', '', '', $foto);

        $this->assertDatabaseHas('ia_interacciones', ['metodo' => 'gemini_multimodal']);
        Http::assertSent(function (Request $q) {
            $parte = $q->data()['contents'][0]['parts'][1]['inline_data'] ?? null;
            if ($parte === null || $parte['mime_type'] !== 'image/jpeg') {
                return false;
            }
            [$w, $h] = getimagesizefromstring(base64_decode($parte['data']));

            return max($w, $h) === 1280 && strlen($parte['data']) < 4_000_000;
        });
    }
}
