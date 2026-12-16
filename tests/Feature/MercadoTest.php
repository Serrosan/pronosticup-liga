<?php

namespace Tests\Feature;

use App\Models\CartaUsuario;
use App\Models\CategoriaCarta;
use App\Models\ConfiguracionMercadoLiga;
use App\Models\ForjaSaldo;
use App\Models\Liga;
use App\Models\Mercado;
use App\Models\Novedad;
use App\Models\Temporada;
use App\Models\TipoCarta;
use App\Models\User;
use App\Notifications\MercadoNuevo;
use App\Services\ForjaService;
use App\Services\MercadoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class MercadoTest extends TestCase
{
    use RefreshDatabase;

    private Liga $liga;
    private User $yo;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();

        $this->liga = Liga::factory()->create(['id_temporada' => Temporada::factory()->create()->id, 'tipo' => 'ConExtras', 'tope_mano_cartas' => 15]);
        $this->yo = User::factory()->create(['liga_activa_id' => $this->liga->id]);
        $this->liga->usuarios()->attach($this->yo->id, ['rol' => 'Miembro']);

        foreach (['Jugadas', 'Faltas'] as $categoria) {
            $cat = CategoriaCarta::create(['nombre' => $categoria, 'activa' => true]);
            foreach (ForjaService::RAREZAS as $rareza) {
                foreach ([1, 2] as $n) {
                    TipoCarta::create(['id_categoria' => $cat->id, 'rareza' => $rareza, 'nombre' => "{$categoria} {$rareza} {$n}", 'descripcion' => 'x', 'codigo_efecto' => strtoupper("PRUEBA-{$categoria}-{$rareza}-{$n}"), 'activa' => true]);
                }
            }
        }
    }

    private function config(array $cambios): void
    {
        ConfiguracionMercadoLiga::updateOrCreate(['id_liga' => $this->liga->id], $cambios);
    }

    private function darPuntos(int $puntos): void
    {
        ForjaSaldo::updateOrCreate(
            ['id_liga' => $this->liga->id, 'id_usuario' => $this->yo->id, 'id_temporada' => $this->liga->id_temporada],
            ['puntos' => $puntos]
        );
    }

    private function mercado(): Mercado
    {
        return app(MercadoService::class)->renovar($this->liga);
    }

    public function test_el_mercado_trae_poco_comun_rara_y_rara_o_legendaria_con_jugada_y_falta(): void
    {
        foreach ([0 => 'Rara', 100 => 'Legendaria'] as $prob => $tercera) {
            $this->config(['prob_legendaria' => $prob]);

            $ofertas = $this->mercado()->ofertas()->with('tipoCarta')->get();

            $this->assertSame(['PocoComun', 'Rara', $tercera], $ofertas->pluck('rareza')->all());
            $this->assertCount(3, $ofertas->pluck('id_tipo_carta')->unique());
            $this->assertCount(2, $ofertas->pluck('tipoCarta.id_categoria')->unique(), 'Al menos una Jugada y una Falta');
            $this->assertSame([5, 8, $tercera === 'Legendaria' ? 13 : 8], $ofertas->pluck('precio')->map(fn ($p) => (int) $p)->all());
        }

        Notification::assertSentTo($this->yo, MercadoNuevo::class);
    }

    public function test_comprar_cobra_y_la_carta_llega_abierta_a_la_mano(): void
    {
        $this->darPuntos(20);
        $oferta = $this->mercado()->ofertas()->first();

        $this->actingAs($this->yo)->postJson("/api/v1/mercado/ofertas/{$oferta->id}/comprar")->assertOk()->assertJsonPath('data.saldo', 15);

        $carta = CartaUsuario::where('origen', 'mercado')->sole();
        $this->assertSame($oferta->id_tipo_carta, $carta->id_tipo_carta);
        $this->assertNotNull($carta->revelada_en);
        $this->assertSame('en_mano', $carta->estado);

        // La misma, otra vez, no.
        $this->actingAs($this->yo)->postJson("/api/v1/mercado/ofertas/{$oferta->id}/comprar")->assertStatus(422);
    }

    public function test_como_mucho_dos_por_mercado_y_sin_puntos_no(): void
    {
        $this->config(['prob_legendaria' => 0]);
        $ofertas = $this->mercado()->ofertas()->get();

        $this->darPuntos(4);
        $this->actingAs($this->yo)->postJson("/api/v1/mercado/ofertas/{$ofertas[0]->id}/comprar")->assertStatus(422);

        $this->darPuntos(100);
        $this->actingAs($this->yo)->postJson("/api/v1/mercado/ofertas/{$ofertas[0]->id}/comprar")->assertOk();
        $this->actingAs($this->yo)->postJson("/api/v1/mercado/ofertas/{$ofertas[1]->id}/comprar")->assertOk();
        $this->actingAs($this->yo)->postJson("/api/v1/mercado/ofertas/{$ofertas[2]->id}/comprar")->assertStatus(422);

        // Otro jugador compra en su propio mercado: no se le ha agotado nada.
        $otro = User::factory()->create(['liga_activa_id' => $this->liga->id]);
        ForjaSaldo::create(['id_liga' => $this->liga->id, 'id_usuario' => $otro->id, 'id_temporada' => $this->liga->id_temporada, 'puntos' => 50]);
        $this->actingAs($otro)->postJson("/api/v1/mercado/ofertas/{$ofertas[0]->id}/comprar")->assertOk();
    }

    public function test_con_la_mano_llena_o_un_mercado_viejo_no_se_compra(): void
    {
        $this->darPuntos(100);
        $vieja = $this->mercado()->ofertas()->first();
        Carbon::setTestNow(now()->addMinute());
        $nueva = $this->mercado()->ofertas()->first();

        $this->actingAs($this->yo)->postJson("/api/v1/mercado/ofertas/{$vieja->id}/comprar")->assertStatus(422);

        $this->liga->update(['tope_mano_cartas' => 1]);
        $this->yo->unsetRelation('ligaActiva');
        CartaUsuario::create(['id_usuario' => $this->yo->id, 'id_liga' => $this->liga->id, 'id_tipo_carta' => TipoCarta::first()->id,
            'jornada_obtenida' => 1, 'obtenida_en' => now(), 'revelada_en' => now(), 'origen' => 'manual', 'estado' => 'en_mano']);
        $this->actingAs($this->yo)->postJson("/api/v1/mercado/ofertas/{$nueva->id}/comprar")->assertStatus(422);

        $this->assertSame(0, CartaUsuario::where('origen', 'mercado')->count());
        Carbon::setTestNow();
    }

    public function test_comprar_una_legendaria_sale_en_las_novedades(): void
    {
        $this->config(['prob_legendaria' => 100]);
        $this->darPuntos(20);
        $legendaria = $this->mercado()->ofertas()->where('rareza', 'Legendaria')->sole();

        $this->actingAs($this->yo)->postJson("/api/v1/mercado/ofertas/{$legendaria->id}/comprar")->assertOk();

        $this->assertSame(1, Novedad::where('id_liga', $this->liga->id)->count());
    }

    public function test_se_renueva_solo_los_dias_y_a_la_hora_configurados_y_una_vez(): void
    {
        $servicio = app(MercadoService::class);

        Carbon::setTestNow(Carbon::parse('2026-12-21 09:00')); // lunes, antes de las 10
        $this->artisan('cartas:renovar-mercado')->assertSuccessful();
        $this->assertSame(0, Mercado::count());

        Carbon::setTestNow(Carbon::parse('2026-12-21 10:00'));
        $this->artisan('cartas:renovar-mercado')->assertSuccessful();
        Carbon::setTestNow(Carbon::parse('2026-12-21 11:00'));
        $this->artisan('cartas:renovar-mercado')->assertSuccessful();
        $this->assertSame(1, Mercado::count(), 'Una sola vez al día');

        Carbon::setTestNow(Carbon::parse('2026-12-22 10:00')); // martes
        $this->artisan('cartas:renovar-mercado')->assertSuccessful();
        $this->assertSame(1, Mercado::count());

        $this->assertSame('jueves a las 10:00', $servicio->estado($this->liga, null)['proxima_renovacion_texto']);
        Carbon::setTestNow();
    }

    public function test_el_estado_del_jugador_trae_ofertas_saldo_y_compras(): void
    {
        $this->darPuntos(7);
        $this->mercado();

        $datos = $this->actingAs($this->yo)->getJson('/api/v1/mercado')->assertOk()->json('data');

        $this->assertCount(3, $datos['ofertas']);
        $this->assertSame(7, $datos['saldo']);
        $this->assertSame(0, $datos['compradas']);
        $this->assertSame(2, $datos['max_compras']);
    }

    public function test_el_admin_no_puede_poner_un_precio_por_debajo_de_fundir_y_puede_renovar(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['es_superadmin' => true])->save();
        $base = ['activo' => true, 'precios' => ['PocoComun' => 5, 'Rara' => 8, 'Legendaria' => 13], 'prob_legendaria' => 25,
            'max_compras' => 2, 'dias' => [1, 4], 'hora' => 10, 'aviso_legendaria' => true];

        $this->actingAs($admin)->putJson("/api/v1/admin/ligas/{$this->liga->id}/configuracion-mercado", array_replace_recursive($base, ['precios' => ['Rara' => 4]]))
            ->assertStatus(422);
        $this->actingAs($admin)->putJson("/api/v1/admin/ligas/{$this->liga->id}/configuracion-mercado", array_replace($base, ['dias' => [5, 1]]))
            ->assertOk()->assertJsonPath('data.dias', [1, 5]);

        $this->actingAs($admin)->postJson("/api/v1/admin/ligas/{$this->liga->id}/mercado/renovar")->assertOk();
        $this->assertSame(1, Mercado::count());

        $tipo = TipoCarta::first();
        $this->actingAs($admin)->putJson("/api/v1/admin/tipos-carta/{$tipo->id}/valor-forja", ['valor_forja' => 3])->assertOk();
        $this->assertSame(3, (int) $tipo->fresh()->valor_forja);

        $this->actingAs($this->yo)->postJson("/api/v1/admin/ligas/{$this->liga->id}/mercado/renovar")->assertForbidden();
    }
}
