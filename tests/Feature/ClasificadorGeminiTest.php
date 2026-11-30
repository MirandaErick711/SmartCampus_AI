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
}
