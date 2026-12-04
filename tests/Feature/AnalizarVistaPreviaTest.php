<?php

namespace Tests\Feature;

use Database\Seeders\CatalogoSeeder;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\CreaUsuarios;
use Tests\TestCase;

/** Botón «Analizar con SmartCampus AI» del formulario (no guarda la incidencia). */
class AnalizarVistaPreviaTest extends TestCase
{
    use RefreshDatabase, CreaUsuarios;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolSeeder::class, CatalogoSeeder::class]);
    }

    private function foto(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('foto.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='));
    }

    private function conGemini(): void
    {
        config(['smartcampus.ia.proveedor' => 'gemini', 'smartcampus.ia.key' => 'clave-de-prueba']);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['candidates' => [['content' => ['parts' => [['text' => json_encode([
            'categoria' => 'Equipamiento', 'subcategoria' => 'Proyectores', 'prioridad' => 'Alta', 'confianza' => 90,
            'justificacion' => 'Proyector apagado.', 'titulo_sugerido' => 'Proyector apagado', 'descripcion_sugerida' => 'Se observa un proyector sin imagen.',
        ], JSON_UNESCAPED_UNICODE)]]]]]], 200)]);
    }

    public function test_sin_texto_ni_foto_responde_422(): void
    {
        $this->actingAs($this->usuario('docente'))->postJson(route('incidencias.analizar'), [])->assertStatus(422);
    }

    public function test_solo_texto_funciona_como_antes(): void
    {
        $this->actingAs($this->usuario('docente'))
            ->postJson(route('incidencias.analizar'), ['titulo' => 'Proyector', 'descripcion' => 'El proyector no enciende'])
            ->assertOk()
            ->assertJsonPath('categoria', 'Equipamiento')
            ->assertJsonPath('modo', 'texto');
    }

    public function test_solo_foto_con_gemini_devuelve_clasificacion_y_texto_generado(): void
    {
        $this->conGemini();

        $this->actingAs($this->usuario('docente'))
            ->post(route('incidencias.analizar'), ['foto' => $this->foto()], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('modo', 'imagen')
            ->assertJsonPath('titulo_sugerido', 'Proyector apagado')
            ->assertJsonPath('confianza', 70);
    }

    public function test_solo_foto_sin_ia_pide_escribir_una_descripcion(): void
    {
        $this->actingAs($this->usuario('docente'))
            ->post(route('incidencias.analizar'), ['foto' => $this->foto()], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonPath('message', 'No se pudo analizar la imagen. Escribe una breve descripción del problema.');
    }
}
