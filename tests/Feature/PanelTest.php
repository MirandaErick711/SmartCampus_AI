<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Ubicacion;
use App\Services\IncidenciaService;
use Database\Seeders\CatalogoSeeder;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\CreaUsuarios;
use Tests\TestCase;

class PanelTest extends TestCase
{
    use RefreshDatabase, CreaUsuarios;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolSeeder::class, CatalogoSeeder::class]);
        Notification::fake();
    }

    public function test_el_panel_entrega_datos_en_vivo_que_reflejan_una_incidencia_nueva(): void
    {
        $admin = $this->usuario('administrador');
        $antes = $this->actingAs($admin)->getJson(route('panel.datos'))->assertOk()
            ->assertJsonStructure(['total', 'kpis' => ['total', 'sinAsignar', 'enAtencion', 'criticas', 'resueltas', 'tasa'], 'estados', 'categorias', 'pabellones', 'cuentas' => ['activas', 'pendientes', 'invitadas', 'inactivas']])
            ->json('total');

        $ub = Ubicacion::where('nombre', 'Laboratorio de Hardware')->firstOrFail();
        app(IncidenciaService::class)->crear($this->usuario('docente'), [
            'titulo' => 'Proyector sin imagen', 'descripcion' => 'El proyector del laboratorio no proyecta imagen.',
            'ubicacion_id' => $ub->id, 'area_id' => Area::first()->id,
        ]);

        $r = $this->actingAs($admin)->getJson(route('panel.datos'))->assertOk()->assertHeader('Cache-Control');
        $this->assertSame($antes + 1, $r->json('total'));
        $pab = collect($r->json('pabellones'))->firstWhere('etiqueta', 'Ingeniería de Sistemas e Informática');
        $this->assertSame(1, $pab['valor']);
    }

    public function test_quien_no_es_administrador_no_recibe_el_resumen_de_cuentas_ni_entra_sin_sesion(): void
    {
        $this->actingAs($this->usuario('docente'))->getJson(route('panel.datos'))->assertOk()->assertJsonPath('cuentas', null);
        auth()->logout();
        $this->getJson(route('panel.datos'))->assertUnauthorized();
    }

    public function test_el_panel_muestra_los_tres_graficos_y_el_indicador_en_vivo(): void
    {
        $this->actingAs($this->usuario('administrador'))->get(route('panel'))->assertOk()
            ->assertSeeInOrder(['gr-pabellon', 'gr-estado', 'gr-categoria'])
            ->assertSee('data-panel-vivo', false)
            ->assertSee('data-kpi="total"', false);
    }
}
