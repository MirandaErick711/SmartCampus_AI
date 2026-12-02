<?php
namespace Tests\Feature;

use App\Exceptions\ReglaIncidencia;
use App\Models\Area;
use App\Models\Incidencia;
use App\Models\Ubicacion;
use App\Services\IncidenciaService;
use Database\Seeders\CatalogoSeeder;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreaUsuarios;
use Tests\TestCase;

/** Reportes con foto y sin (todo o parte del) texto. Aquí rige el motor de reglas, que no lee imágenes. */
class SoloImagenTest extends TestCase
{
    use RefreshDatabase, CreaUsuarios;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolSeeder::class, CatalogoSeeder::class]);
        Notification::fake();
        Storage::fake('local');
    }

    private function foto(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('foto.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='));
    }

    private function lugar(array $extra = []): array
    {
        return array_merge([
            'ubicacion_id' => Ubicacion::orderBy('id')->first()->id,
            'area_id'      => Area::orderBy('id')->first()->id,
        ], $extra);
    }

    public function test_sin_texto_y_sin_foto_el_formulario_pide_texto(): void
    {
        $this->actingAs($this->usuario('docente'))
            ->post(route('incidencias.store'), $this->lugar())
            ->assertSessionHasErrors(['titulo', 'descripcion']);
    }

    public function test_con_foto_el_formulario_acepta_texto_vacio(): void
    {
        $this->actingAs($this->usuario('docente'))
            ->post(route('incidencias.store'), $this->lugar(['foto' => $this->foto()]))
            ->assertSessionDoesntHaveErrors(['titulo', 'descripcion']);
    }

    public function test_solo_foto_sin_ia_no_crea_una_incidencia_vacia(): void
    {
        $autor = $this->usuario('docente');

        try {
            app(IncidenciaService::class)->crear($autor, $this->lugar(), $this->foto());
            $this->fail('Debió rechazar el reporte sin texto.');
        } catch (ReglaIncidencia $e) {
            $this->assertStringContainsString('Escribe una breve descripción', $e->getMessage());
        }

        $this->assertSame(0, Incidencia::count());
    }

    public function test_solo_foto_sin_ia_vuelve_al_formulario_con_aviso(): void
    {
        $this->actingAs($this->usuario('docente'))
            ->from(route('incidencias.create'))
            ->post(route('incidencias.store'), $this->lugar(['foto' => $this->foto()]))
            ->assertRedirect(route('incidencias.create'))
            ->assertSessionHas('error');
        $this->assertSame(0, Incidencia::count());
    }

    public function test_solo_titulo_con_foto_completa_la_descripcion_con_el_titulo(): void
    {
        $inc = app(IncidenciaService::class)->crear($this->usuario('docente'), $this->lugar(['titulo' => 'Proyector no enciende']), $this->foto());

        $this->assertSame('Proyector no enciende', $inc->titulo);
        $this->assertSame('Proyector no enciende', $inc->descripcion);
        $this->assertFalse($inc->texto_generado_ia); // no lo generó la IA: se copió del título
    }

    public function test_texto_normal_queda_con_modo_texto(): void
    {
        $inc = app(IncidenciaService::class)->crear($this->usuario('docente'), $this->lugar([
            'titulo' => 'Luminaria parpadea', 'descripcion' => 'La luminaria del techo parpadea desde ayer.',
        ]));

        $this->assertFalse($inc->texto_generado_ia);
        $this->assertSame('texto', $inc->analisis->modo);
    }
}