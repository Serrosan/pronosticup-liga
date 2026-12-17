<?php

namespace Tests\Feature;

use App\Models\CategoriaCarta;
use App\Models\Liga;
use App\Models\Temporada;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LimitesCartasJornadaTest extends TestCase
{
    use RefreshDatabase;

    public function test_por_defecto_2_jugadas_y_1_falta_y_el_admin_los_cambia(): void
    {
        CategoriaCarta::create(['nombre' => 'Jugadas', 'activa' => true]);
        $liga = Liga::factory()->create(['id_temporada' => Temporada::factory()->create()->id, 'tipo' => 'ConExtras', 'tope_mano_cartas' => 15]);
        $admin = User::factory()->create(['liga_activa_id' => $liga->id]);
        $admin->forceFill(['es_superadmin' => true])->save();
        $liga->usuarios()->attach($admin->id, ['rol' => 'Admin']);

        $config = $this->actingAs($admin)->getJson("/api/v1/admin/ligas/{$liga->id}/configuracion-cartas")->assertOk()->json('data');
        $this->assertSame(2, $config['liga']['max_jugadas_jornada']);
        $this->assertSame(1, $config['liga']['max_faltas_jornada']);

        $this->actingAs($admin)->putJson("/api/v1/admin/ligas/{$liga->id}/configuracion-cartas", [
            'tope_mano_cartas' => 15,
            'max_jugadas_jornada' => 3,
            'max_faltas_jornada' => 2,
            'categorias' => collect($config['categorias'])->map(fn ($c) => ['id_categoria' => $c['id_categoria'], 'cantidad_reparto_semanal' => $c['cantidad_reparto_semanal'], 'rarezas' => $c['rarezas']])->all(),
            'bonus_top3' => collect($config['bonus_top3'])->map(fn ($b) => ['posicion' => $b['posicion'], 'rarezas' => $b['rarezas']])->all(),
        ])->assertOk();

        $liga->refresh();
        $this->assertSame(3, (int) $liga->max_jugadas_jornada);
        $this->assertSame(2, (int) $liga->max_faltas_jornada);

        $admin->unsetRelation('ligaActiva');
        $datos = $this->actingAs($admin)->getJson('/api/v1/mis-cartas')->assertOk()->json('data');
        $this->assertSame(3, $datos['max_jugadas_jornada']);
        $this->assertSame(2, $datos['max_faltas_jornada']);
    }
}
