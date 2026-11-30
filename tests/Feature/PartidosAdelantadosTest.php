<?php

namespace Tests\Feature;

use App\Jobs\Partidos\SincronizarPartidosJob;
use App\Models\CalendarioPartido;
use App\Models\CartaUsuario;
use App\Models\CategoriaCarta;
use App\Models\EventoPuntos;
use App\Models\TipoCarta;
use App\Services\MotorEfectosCartas;
use App\Models\Equipo;
use App\Models\GoleadorJornada;
use App\Models\Jugador;
use App\Models\Liga;
use App\Models\Temporada;
use App\Models\User;
use App\Services\FootballDataService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Caso real: R. Sociedad - Real Madrid y Barcelona - Atlético, de la J23 (07/02),
 * se juegan el 02/12 por la Supercopa, en plena J15.
 */
class PartidosAdelantadosTest extends TestCase
{
    use RefreshDatabase;

    private Temporada $temporada;
    private Liga $liga;
    private User $yo;
    private CalendarioPartido $adelantado;
    private CalendarioPartido $normal;

    protected function setUp(): void
    {
        parent::setUp();

        $this->temporada = Temporada::factory()->create();
        $this->liga = Liga::factory()->create(['id_temporada' => $this->temporada->id]); // liga sin cartas: no hay apertura por jornadas
        $this->yo = User::factory()->create(['liga_activa_id' => $this->liga->id]);
        $this->liga->usuarios()->attach($this->yo->id, ['rol' => 'Miembro']);

        $partido = fn (int $jornada, string $estado, $horario, array $extra = []) => CalendarioPartido::factory()->create(array_merge([
            'id_temporada' => $this->temporada->id, 'jornada' => $jornada, 'estado' => $estado, 'horario_estimado' => $horario,
            'id_equipo_local' => Equipo::factory(), 'id_equipo_visitante' => Equipo::factory(),
            'goles_casa' => $estado === 'Jugado' ? 2 : null, 'goles_fuera' => $estado === 'Jugado' ? 1 : null,
        ], $extra));

        // J23: 8 partidos dentro de dos meses y 2 adelantados ya jugados.
        foreach (range(1, 8) as $_) {
            $this->normal = $partido(23, 'Programado', now()->addDays(60));
        }
        $this->adelantado = $partido(23, 'Jugado', now()->subHours(3));
        $partido(23, 'Jugado', now()->subHours(1));
    }

    public function test_un_adelantado_que_ya_ha_empezado_no_admite_pronosticos_aunque_su_jornada_siga_abierta(): void
    {
        $this->assertFalse(CalendarioPartido::jornadaBloqueada($this->temporada->id, 23), 'Los adelantados no bloquean la jornada');

        $this->actingAs($this->yo)->postJson('/api/v1/pronosticos', ['id_partido' => $this->adelantado->id, 'goles_local_predicho' => 2, 'goles_visitante_predicho' => 1])
            ->assertStatus(422)->assertJsonFragment(['message' => 'Este partido ya ha empezado: no admite pronósticos.']);

        $this->actingAs($this->yo)->postJson('/api/v1/pronosticos', ['id_partido' => $this->normal->id, 'goles_local_predicho' => 1, 'goles_visitante_predicho' => 0])
            ->assertSuccessful();
    }

    public function test_tampoco_se_pueden_elegir_goleadores_de_esos_equipos_pero_si_del_resto(): void
    {
        $columna = CalendarioPartido::columnaEquipoDeJugador();
        if (! $columna) {
            $this->markTestSkipped('La tabla de jugadores no tiene columna de equipo conocida.');
        }

        $deAdelantado = Jugador::factory()->create([$columna => $this->adelantado->id_equipo_local]);
        $deOtro = Jugador::factory()->create([$columna => $this->normal->id_equipo_local]);

        $this->actingAs($this->yo)->postJson('/api/v1/jornadas/23/goleadores', ['jugadores' => [$deAdelantado->id]])
            ->assertStatus(422);
        $this->actingAs($this->yo)->postJson('/api/v1/jornadas/23/goleadores', ['jugadores' => [$deOtro->id]])
            ->assertSuccessful();

        $motivos = $this->actingAs($this->yo)->getJson('/api/v1/jornadas/23/goleadores-bloqueados')->assertOk()->json('data');
        $this->assertArrayHasKey($deAdelantado->id, $motivos);
        $this->assertArrayNotHasKey($deOtro->id, $motivos);
    }

    public function test_quien_ya_lo_tenia_elegido_de_antes_puede_seguir_guardando(): void
    {
        $columna = CalendarioPartido::columnaEquipoDeJugador();
        if (! $columna) {
            $this->markTestSkipped('La tabla de jugadores no tiene columna de equipo conocida.');
        }

        $deAdelantado = Jugador::factory()->create([$columna => $this->adelantado->id_equipo_local]);
        $deOtro = Jugador::factory()->create([$columna => $this->normal->id_equipo_local]);
        GoleadorJornada::create(['id_usuario' => $this->yo->id, 'id_liga' => $this->liga->id, 'jornada' => 23, 'id_jugador' => $deAdelantado->id]);

        $this->actingAs($this->yo)->postJson('/api/v1/jornadas/23/goleadores', ['jugadores' => [$deAdelantado->id, $deOtro->id]])
            ->assertSuccessful();
    }

    public function test_el_contador_de_pendientes_no_salta_a_la_jornada_del_adelantado(): void
    {
        // La J15 empieza dentro de 4 días; antes, otro adelantado de la J23 aún por jugar.
        foreach (range(1, 3) as $_) {
            CalendarioPartido::factory()->create([
                'id_temporada' => $this->temporada->id, 'jornada' => 15, 'estado' => 'Programado', 'horario_estimado' => now()->addDays(4),
                'id_equipo_local' => Equipo::factory(), 'id_equipo_visitante' => Equipo::factory(),
            ]);
        }
        $this->adelantado->forceFill(['estado' => 'Programado', 'horario_estimado' => now()->addDay(), 'goles_casa' => null, 'goles_fuera' => null])->save();

        $this->actingAs($this->yo)->getJson('/api/v1/pronosticos/pendientes-cuenta')->assertOk()->assertJsonPath('data.jornada', 15);
    }

    public function test_la_sincronizacion_no_devuelve_a_febrero_un_adelantado_que_football_data_aun_no_ha_recogido(): void
    {
        $this->adelantado->forceFill(['estado' => 'Programado', 'goles_casa' => null, 'goles_fuera' => null, 'id_partido_api' => 990228, 'horario_estimado' => now()->subMinutes(5)])->save();
        $horaPuesta = $this->adelantado->fresh()->horario_estimado;

        $this->mock(FootballDataService::class, fn ($m) => $m->shouldReceive('obtenerJornada')->andReturn([[
            'id' => 990228, 'status' => 'TIMED', 'referees' => [], 'utcDate' => now()->addDays(60)->toIso8601String(),
            'score' => ['fullTime' => ['home' => null, 'away' => null]],
        ]]));

        (new SincronizarPartidosJob)->handle(app(FootballDataService::class));

        $this->assertTrue($this->adelantado->fresh()->horario_estimado->equalTo($horaPuesta), 'Conserva la hora puesta a mano');
    }

    public function test_un_partido_futuro_sigue_cogiendo_la_hora_de_football_data(): void
    {
        $this->adelantado->forceFill(['estado' => 'Programado', 'goles_casa' => null, 'goles_fuera' => null, 'id_partido_api' => 990229, 'horario_estimado' => now()->subMinutes(5)])->save();
        $nueva = now()->addMinutes(30)->startOfMinute();

        $this->mock(FootballDataService::class, fn ($m) => $m->shouldReceive('obtenerJornada')->andReturn([[
            'id' => 990229, 'status' => 'TIMED', 'referees' => [], 'utcDate' => $nueva->toIso8601String(),
            'score' => ['fullTime' => ['home' => null, 'away' => null]],
        ]]));

        (new SincronizarPartidosJob)->handle(app(FootballDataService::class));

        $this->assertTrue($this->adelantado->fresh()->horario_estimado->equalTo($nueva), 'Un retraso de minutos sí se recoge');
    }
    public function test_en_una_liga_con_cartas_el_adelantado_se_puede_pronosticar_ya_aunque_su_jornada_siga_cerrada(): void
    {
        $basiliga = Liga::factory()->create(['id_temporada' => $this->temporada->id, 'tipo' => 'ConExtras']);
        $jugador = User::factory()->create(['liga_activa_id' => $basiliga->id]);
        $basiliga->usuarios()->attach($jugador->id, ['rol' => 'Miembro']);

        // La J15 está en juego; el adelantado de la J23 es pasado mañana.
        foreach (range(1, 3) as $_) {
            CalendarioPartido::factory()->create([
                'id_temporada' => $this->temporada->id, 'jornada' => 15, 'estado' => 'Programado', 'horario_estimado' => now()->addDays(4),
                'id_equipo_local' => Equipo::factory(), 'id_equipo_visitante' => Equipo::factory(),
            ]);
        }
        $this->adelantado->forceFill(['estado' => 'Programado', 'horario_estimado' => now()->addDays(2), 'goles_casa' => null, 'goles_fuera' => null])->save();

        $this->actingAs($jugador)->postJson('/api/v1/pronosticos', ['id_partido' => $this->adelantado->id, 'goles_local_predicho' => 1, 'goles_visitante_predicho' => 1])
            ->assertSuccessful();
        $this->actingAs($jugador)->postJson('/api/v1/pronosticos', ['id_partido' => $this->normal->id, 'goles_local_predicho' => 1, 'goles_visitante_predicho' => 0])
            ->assertStatus(422);

        $partidos = collect($this->actingAs($jugador)->getJson('/api/v1/jornadas/23/partidos')->assertOk()->json('data'))->keyBy('id');
        $this->assertTrue($partidos[$this->adelantado->id]['abierto_aparte']);
        $this->assertTrue($partidos[$this->adelantado->id]['adelantado']);
        $this->assertFalse($partidos[$this->normal->id]['abierto_aparte']);
    }

    public function test_el_crack_no_cuenta_un_adelantado_que_ya_se_habia_jugado_al_jugar_la_carta(): void
    {
        $jugadas = CategoriaCarta::create(['nombre' => 'Jugadas', 'activa' => true]);
        $crack = TipoCarta::create(['id_categoria' => $jugadas->id, 'rareza' => 'Legendaria', 'nombre' => 'Crack', 'descripcion' => 'x', 'codigo_efecto' => 'JUG-LEG-CRACK', 'activa' => true]);
        $carta = CartaUsuario::forceCreate([
            'id_usuario' => $this->yo->id, 'id_liga' => $this->liga->id, 'id_tipo_carta' => $crack->id, 'jornada_obtenida' => 22,
            'obtenida_en' => now(), 'revelada_en' => now(), 'origen' => 'reparto_semanal', 'estado' => 'jugada',
            'jornada_efecto' => 23, 'jugada_en' => now(), 'puntos_generados' => 0,
        ]);
        $exacto = fn (CalendarioPartido $p) => EventoPuntos::create(['id_usuario' => $this->yo->id, 'id_liga' => $this->liga->id, 'id_partido' => $p->id, 'jornada' => 23, 'tipo_evento' => 'AciertoExacto', 'puntos' => 5]);

        $exacto($this->adelantado); // jugado hace 3 h, antes de jugar la carta: no cuenta
        $exacto($this->normal);
        $this->assertSame([], app(MotorEfectosCartas::class)->resolverBonosMultiPartido($this->liga->id, 23));
        $this->assertSame('resuelta_no_cumplida', $carta->fresh()->estado);

        $otro = CalendarioPartido::where('jornada', 23)->where('estado', 'Programado')->where('id', '!=', $this->normal->id)->first();
        $exacto($otro);
        $this->assertSame([$this->yo->id => 6], app(MotorEfectosCartas::class)->resolverBonosMultiPartido($this->liga->id, 23));
    }
}
