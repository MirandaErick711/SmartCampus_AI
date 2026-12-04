<?php

namespace Tests\Feature;

use App\Exceptions\ReglaIncidencia;
use App\Models\Area;
use App\Models\IaInteraccion;
use App\Models\Incidencia;
use App\Models\Ubicacion;
use App\Services\ClasificadorIA;
use App\Services\IncidenciaService;
use Database\Seeders\CatalogoSeeder;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreaUsuarios;
use Tests\TestCase;

/** Reportes con foto y sin texto, analizados por Gemini (simulado con Http::fake). */
class GeminiSoloImagenTest extends TestCase
{
    use RefreshDatabase, CreaUsuarios;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolSeeder::class, CatalogoSeeder::class]);
        Notification::fake();
        Storage::fake('local');
        config(['smartcampus.ia.proveedor' => 'gemini', 'smartcampus.ia.key' => 'clave-de-prueba', 'smartcampus.ia.modelo' => 'gemini-test']);
    }

    private function foto(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('foto.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='));
    }

    private function fakeGemini(array $extra = [], int $estado = 200): void
    {
        $d = array_merge([
            'categoria' => 'Equipamiento', 'subcategoria' => 'Proyectores', 'prioridad' => 'Alta', 'confianza' => 95,
            'palabras_clave' => [], 'objetos_visibles' => ['proyector'], 'justificacion' => 'Se ve un proyector apagado.',
            'titulo_sugerido' => 'Proyector apagado en el aula', 'descripcion_sugerida' => 'En la foto se observa un proyector sin imagen.',
        ], $extra);

        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(
            $estado === 200 ? ['candidates' => [['content' => ['parts' => [['text' => json_encode($d, JSON_UNESCAPED_UNICODE)]]]]]] : ['error' => ['status' => 'UNAVAILABLE']],
            $estado
        )]);
    }

    private function lugar(): array
    {
        return ['ubicacion_id' => Ubicacion::orderBy('id')->first()->id, 'area_id' => Area::orderBy('id')->first()->id];
    }

    public function test_solo_imagen_se_envia_con_prompt_fijo_y_sin_texto_del_usuario(): void
    {
        $this->fakeGemini();

        $r = app(ClasificadorIA::class)->analizar('', '', true, '', '', '', $this->foto());

        $this->assertSame('imagen', $r['modo']);
        $this->assertSame('Equipamiento', $r['categoria']);
        $this->assertSame('Proyector apagado en el aula', $r['titulo_sugerido']);
        Http::assertSent(function (Request $q) {
            $d = $q->data();

            return isset($d['systemInstruction']['parts'][0]['text'])
                && str_contains($d['contents'][0]['parts'][0]['text'], 'SOLO con la fotografía')
                && isset($d['contents'][0]['parts'][1]['inline_data']['data']);
        });
        $this->assertDatabaseHas('ia_interacciones', ['metodo' => 'gemini_imagen', 'con_imagen' => true, 'entrada' => '(solo imagen)', 'exitosa' => true]);
    }

    public function test_solo_imagen_limita_la_confianza(): void
    {
        $this->fakeGemini(['confianza' => 99]);

        $r = app(ClasificadorIA::class)->analizar('', '', true, '', '', '', $this->foto());

        $this->assertSame(70, $r['confianza']);
        $this->assertStringContainsString('SOLO en la fotografía', implode(' ', $r['explicacion']));
    }

    public function test_texto_mas_imagen_no_se_limita_y_conserva_el_modo(): void
    {
        $this->fakeGemini(['confianza' => 95]);

        $r = app(ClasificadorIA::class)->analizar('Proyector', 'El proyector no enciende', true, '', '', '', $this->foto());

        $this->assertSame('texto_imagen', $r['modo']);
        $this->assertSame(95, $r['confianza']);
        $this->assertDatabaseHas('ia_interacciones', ['metodo' => 'gemini_multimodal']);
    }

    public function test_crear_incidencia_solo_con_foto_usa_el_texto_generado(): void
    {
        $this->fakeGemini();
        $autor = $this->usuario('docente');

        $inc = app(IncidenciaService::class)->crear($autor, $this->lugar(), $this->foto());

        $this->assertSame('Proyector apagado en el aula', $inc->titulo);
        $this->assertStringContainsString('proyector', $inc->descripcion);
        $this->assertTrue($inc->texto_generado_ia);
        $this->assertSame('imagen', $inc->analisis->modo);
        $this->assertSame(70, $inc->analisis->confianza);
        $this->assertSame($inc->id, IaInteraccion::first()->incidencia_id);
    }

    public function test_si_el_usuario_escribio_texto_no_se_reemplaza(): void
    {
        $this->fakeGemini();

        $inc = app(IncidenciaService::class)->crear($this->usuario('docente'), $this->lugar() + [
            'titulo' => 'Proyector del aula 302', 'descripcion' => 'No enciende desde el lunes.',
        ], $this->foto());

        $this->assertSame('Proyector del aula 302', $inc->titulo);
        $this->assertFalse($inc->texto_generado_ia);
        $this->assertSame('texto_imagen', $inc->analisis->modo);
    }

    public function test_solo_descripcion_con_foto_genera_solo_el_titulo(): void
    {
        $this->fakeGemini();

        $inc = app(IncidenciaService::class)->crear($this->usuario('docente'), $this->lugar() + ['descripcion' => 'No enciende desde el lunes.'], $this->foto());

        $this->assertSame('Proyector apagado en el aula', $inc->titulo);
        $this->assertSame('No enciende desde el lunes.', $inc->descripcion);
        $this->assertTrue($inc->texto_generado_ia);
    }

    public function test_si_gemini_falla_y_no_hay_texto_no_se_crea_la_incidencia(): void
    {
        $this->fakeGemini([], 503);

        $this->expectException(ReglaIncidencia::class);
        try {
            app(IncidenciaService::class)->crear($this->usuario('docente'), $this->lugar(), $this->foto());
        } finally {
            $this->assertSame(0, Incidencia::count());
            $this->assertDatabaseHas('ia_interacciones', ['metodo' => 'gemini_imagen', 'exitosa' => false]);
        }
    }
}
