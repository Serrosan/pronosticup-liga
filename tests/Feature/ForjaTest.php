<?php

namespace Tests\Feature;

use App\Models\CartaUsuario;
use App\Models\CategoriaCarta;
use App\Models\ForjaSaldo;
use App\Models\Liga;
use App\Models\Novedad;
use App\Models\Temporada;
use App\Models\TipoCarta;
use App\Models\User;
use App\Services\ForjaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ForjaTest extends TestCase
{
    use RefreshDatabase;

    private Liga $liga;
    private User $yo;

    protected function setUp(): void
    {
        parent::setUp();

        $this->liga = Liga::factory()->create(['id_temporada' => Temporada::factory()->create()->id, 'tipo' => 'ConExtras', 'tope_mano_cartas' => 15]);
        $this->yo = User::factory()->create(['liga_activa_id' => $this->liga->id]);
        $this->liga->usuarios()->attach($this->yo->id, ['rol' => 'Miembro']);

        foreach (['Jugadas', 'Faltas'] as $categoria) {
            $cat = CategoriaCarta::create(['nombre' => $categoria, 'activa' => true]);
            foreach (ForjaService::RAREZAS as $rareza) {
                TipoCarta::create(['id_categoria' => $cat->id, 'rareza' => $rareza, 'nombre' => "{$categoria} {$rareza}", 'descripcion' => 'x', 'codigo_efecto' => strtoupper("PRUEBA-{$categoria}-{$rareza}"), 'activa' => true]);
            }
        }
    }

    private function carta(string $rareza, array $extra = []): CartaUsuario
    {
        $tipo = TipoCarta::where('rareza', $rareza)->first();

        return CartaUsuario::forceCreate(array_merge([
            'id_usuario' => $this->yo->id, 'id_liga' => $this->liga->id, 'id_tipo_carta' => $tipo->id,
            'jornada_obtenida' => 10, 'obtenida_en' => now(), 'revelada_en' => now(), 'origen' => 'reparto_semanal', 'estado' => 'en_mano',
        ], $extra));
    }

    private function darPuntos(int $puntos): void
    {
        ForjaSaldo::create(['id_liga' => $this->liga->id, 'id_usuario' => $this->yo->id, 'id_temporada' => $this->liga->id_temporada, 'puntos' => $puntos]);
    }

    public function test_fundir_da_los_puntos_de_su_rareza_y_la_carta_queda_fundida(): void
    {
        $rara = $this->carta('Rara');

        $this->actingAs($this->yo)->postJson("/api/v1/mis-cartas/{$rara->id}/fundir")->assertOk()->assertJsonPath('data.puntos', 4);
        $this->assertSame('fundida', $rara->fresh()->estado);
        $this->assertSame(4, app(ForjaService::class)->saldo($this->liga, $this->yo->id));

        // El valor especial de una carta manda sobre el de su rareza.
        $comun = $this->carta('Comun');
        $comun->tipoCarta->forceFill(['valor_forja' => 3])->save();
        $this->actingAs($this->yo)->postJson("/api/v1/mis-cartas/{$comun->id}/fundir")->assertOk()->assertJsonPath('data.saldo', 7);
    }

    public function test_no_se_funde_un_sobre_sin_abrir_ni_una_carta_ajena_ni_dos_veces(): void
    {
        $sobre = $this->carta('Rara', ['revelada_en' => null]);
        $this->actingAs($this->yo)->postJson("/api/v1/mis-cartas/{$sobre->id}/fundir")->assertStatus(422);

        $otro = User::factory()->create(['liga_activa_id' => $this->liga->id]);
        $mia = $this->carta('Comun');
        $this->actingAs($otro)->postJson("/api/v1/mis-cartas/{$mia->id}/fundir")->assertStatus(422);

        $this->actingAs($this->yo)->postJson("/api/v1/mis-cartas/{$mia->id}/fundir")->assertOk();
        $this->actingAs($this->yo)->postJson("/api/v1/mis-cartas/{$mia->id}/fundir")->assertStatus(422);
        $this->assertSame(1, app(ForjaService::class)->saldo($this->liga, $this->yo->id));
    }

    public function test_una_tirada_cobra_y_da_un_sobre_de_esa_rareza_o_mejor(): void
    {
        $this->darPuntos(10);

        $this->actingAs($this->yo)->postJson('/api/v1/forja/tirada', ['rareza_minima' => 'Rara'])->assertOk()->assertJsonPath('data.saldo', 4);

        $nueva = CartaUsuario::where('origen', 'forja')->with('tipoCarta')->sole();
        $this->assertContains($nueva->tipoCarta->rareza, ['Rara', 'Legendaria']);
        $this->assertNull($nueva->revelada_en, 'Llega como sobre');
    }

    public function test_sin_puntos_o_con_la_mano_llena_no_se_puede_tirar(): void
    {
        $this->darPuntos(3);
        $this->actingAs($this->yo)->postJson('/api/v1/forja/tirada', ['rareza_minima' => 'PocoComun'])->assertStatus(422);

        ForjaSaldo::query()->update(['puntos' => 100]);
        $this->liga->update(['tope_mano_cartas' => 2]);
        $this->yo->unsetRelation('ligaActiva');
        $this->carta('Comun');
        $this->carta('Comun');
        $this->actingAs($this->yo)->postJson('/api/v1/forja/tirada', ['rareza_minima' => 'PocoComun'])->assertStatus(422);

        $this->assertSame(0, CartaUsuario::where('origen', 'forja')->count());
    }

    public function test_una_legendaria_sale_en_la_novedad_de_la_liga(): void
    {
        $this->darPuntos(10);

        $this->actingAs($this->yo)->postJson('/api/v1/forja/tirada', ['rareza_minima' => 'Legendaria'])->assertOk();

        $this->assertSame('Legendaria', CartaUsuario::where('origen', 'forja')->with('tipoCarta')->sole()->tipoCarta->rareza);
        $this->assertSame(1, Novedad::where('id_liga', $this->liga->id)->count());
    }

    public function test_el_estado_ensena_saldo_precios_y_probabilidades(): void
    {
        $this->darPuntos(5);

        $datos = $this->actingAs($this->yo)->getJson('/api/v1/forja')->assertOk()->json('data');

        $this->assertSame(5, $datos['saldo']);
        $this->assertSame([true, false, false], array_column($datos['tiradas'], 'alcanza'));
        foreach ($datos['tiradas'] as $tirada) {
            $this->assertEqualsWithDelta(100, array_sum($tirada['probabilidades']), 0.5);
        }
    }

    public function test_el_admin_no_puede_poner_un_precio_que_rompa_la_regla_de_oro(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['es_superadmin' => true])->save();
        $base = ['valores' => ForjaService::POR_DEFECTO['valores'], 'precios_tirada' => ForjaService::POR_DEFECTO['precios_tirada'], 'aviso_legendaria' => true];

        $this->actingAs($admin)->putJson("/api/v1/admin/ligas/{$this->liga->id}/configuracion-forja", array_replace_recursive($base, ['precios_tirada' => ['Legendaria' => 8]]))
            ->assertStatus(422);

        $this->actingAs($admin)->putJson("/api/v1/admin/ligas/{$this->liga->id}/configuracion-forja", array_replace_recursive($base, ['precios_tirada' => ['Rara' => 7]]))
            ->assertOk()->assertJsonPath('data.precios_tirada.Rara', 7);
    }
}
