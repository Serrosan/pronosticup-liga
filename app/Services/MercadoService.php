<?php

namespace App\Services;

use App\Exceptions\ForjaException;
use App\Models\CartaUsuario;
use App\Models\CategoriaCarta;
use App\Models\ConfiguracionMercadoLiga;
use App\Models\Liga;
use App\Models\Mercado;
use App\Models\MercadoCompra;
use App\Models\MercadoOferta;
use App\Models\TipoCarta;
use App\Models\User;
use App\Models\CalendarioPartido;
use App\Notifications\MercadoNuevo;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * El Mercado (ver el manual «La Forja y el Mercado»):
 *  - 3 cartas con precio, las mismas para toda la liga; cada uno compra en su propio
 *    mercado (comprar no se la quita a nadie);
 *  - hueco 1 Poco común, hueco 2 Rara, hueco 3 Rara o (a veces) Legendaria;
 *  - salen más las cartas que menos han salido en la liga, y siempre hay al menos una
 *    Jugada y una Falta;
 *  - se paga con los puntos de la Forja; como mucho max_compras por mercado.
 *
 * Regla de oro: una carta del Mercado siempre cuesta más de lo que da fundirla.
 */
class MercadoService
{
    public const POR_DEFECTO = [
        'activo' => true,
        'precios' => ['PocoComun' => 5, 'Rara' => 8, 'Legendaria' => 13],
        'prob_legendaria' => 25,
        'max_compras' => 2,
        'dias' => [1, 4],
        'hora' => 10,
        'aviso_legendaria' => true,
    ];

    public const DIAS = [1 => 'lunes', 2 => 'martes', 3 => 'miércoles', 4 => 'jueves', 5 => 'viernes', 6 => 'sábado', 7 => 'domingo'];

    public function __construct(private ForjaService $forja) {}

    public function configuracion(Liga $liga): array
    {
        $fila = ConfiguracionMercadoLiga::where('id_liga', $liga->id)->first();

        if (! $fila) {
            return self::POR_DEFECTO;
        }

        return [
            'activo' => (bool) $fila->activo,
            'precios' => [
                'PocoComun' => (int) $fila->precio_poco_comun,
                'Rara' => (int) $fila->precio_rara,
                'Legendaria' => (int) $fila->precio_legendaria,
            ],
            'prob_legendaria' => (int) $fila->prob_legendaria,
            'max_compras' => (int) $fila->max_compras,
            'dias' => self::diasDe($fila->dias),
            'hora' => (int) $fila->hora,
            'aviso_legendaria' => (bool) $fila->aviso_legendaria,
        ];
    }

    /** @return array<int,int> */
    public static function diasDe(?string $texto): array
    {
        $dias = array_values(array_unique(array_filter(array_map('intval', explode(',', (string) $texto)), fn ($d) => $d >= 1 && $d <= 7)));
        sort($dias);

        return $dias;
    }

    public function actual(Liga $liga): ?Mercado
    {
        return Mercado::where('id_liga', $liga->id)->orderByDesc('abierto_en')->orderByDesc('id')->first();
    }

    // ------------------------------------------------------------------
    // Renovar

    public function tocaRenovar(Liga $liga, CarbonInterface $ahora): bool
    {
        $config = $this->configuracion($liga);

        if (! $config['activo'] || ! in_array($ahora->dayOfWeekIso, $config['dias'], true) || $ahora->hour < $config['hora']) {
            return false;
        }

        $ultimo = $this->actual($liga);

        return ! $ultimo || ! $ultimo->abierto_en->isSameDay($ahora);
    }

    /** Cuándo abre el siguiente (para enseñarlo). */
    public function proximaRenovacion(Liga $liga, CarbonInterface $ahora): ?CarbonInterface
    {
        $config = $this->configuracion($liga);

        if (! $config['activo'] || ! $config['dias']) {
            return null;
        }

        for ($i = 0; $i <= 7; $i++) {
            $dia = $ahora->copy()->startOfDay()->addDays($i)->setTime($config['hora'], 0);
            if (in_array($dia->dayOfWeekIso, $config['dias'], true) && $dia->greaterThan($ahora)) {
                return $dia;
            }
        }

        return null;
    }

    public function renovar(Liga $liga, bool $avisar = true): ?Mercado
    {
        $config = $this->configuracion($liga);
        $elegidas = $this->elegirCartas($liga, $config);

        if ($elegidas->isEmpty()) {
            return null;
        }

        $mercado = DB::transaction(function () use ($liga, $elegidas) {
            $mercado = Mercado::create(['id_liga' => $liga->id, 'id_temporada' => $liga->id_temporada, 'abierto_en' => now()]);

            foreach ($elegidas->values() as $i => [$tipo, $precio]) {
                MercadoOferta::create([
                    'id_mercado' => $mercado->id,
                    'posicion' => $i + 1,
                    'id_tipo_carta' => $tipo->id,
                    'rareza' => $tipo->rareza,
                    'precio' => $precio,
                ]);
            }

            return $mercado;
        });

        if ($avisar) {
            $hayLegendaria = $elegidas->contains(fn ($e) => $e[0]->rareza === 'Legendaria');
            foreach ($liga->usuarios()->get() as $usuario) {
                $usuario->notify(new MercadoNuevo($liga->nombre, $hayLegendaria));
            }
        }

        return $mercado;
    }

    /**
     * Las cartas del mercado nuevo, con su precio.
     *
     * @return Collection<int,array{0:TipoCarta,1:int}>
     */
    public function elegirCartas(Liga $liga, array $config): Collection
    {
        $tercera = mt_rand(1, 100) <= $config['prob_legendaria'] ? 'Legendaria' : 'Rara';
        $huecos = ['PocoComun', 'Rara', $tercera];

        $idsCategorias = CategoriaCarta::where('activa', true)->pluck('id');
        $catalogo = TipoCarta::where('activa', true)->whereIn('id_categoria', $idsCategorias)->get();

        if ($catalogo->isEmpty()) {
            return collect();
        }

        // Cuántas veces ha salido cada carta en esta liga: cuanto menos, más fácil que salga aquí.
        $salidas = CartaUsuario::where('id_liga', $liga->id)
            ->selectRaw('id_tipo_carta, COUNT(*) as total')
            ->groupBy('id_tipo_carta')
            ->pluck('total', 'id_tipo_carta');

        $hayDosCategorias = $catalogo->pluck('id_categoria')->unique()->count() >= 2;
        $mejor = null;

        for ($intento = 0; $intento < 40; $intento++) {
            $usadas = [];
            $elegidas = [];

            foreach ($huecos as $rareza) {
                $tipo = $this->elegirUna($catalogo, $rareza, $usadas, $salidas);
                if ($tipo) {
                    $usadas[] = $tipo->id;
                    $elegidas[] = $tipo;
                }
            }

            $mejor ??= $elegidas;
            $categorias = collect($elegidas)->pluck('id_categoria')->unique()->count();

            if (! $hayDosCategorias || $categorias >= 2) {
                $mejor = $elegidas;
                break;
            }
        }

        return collect($mejor)->map(fn (TipoCarta $tipo) => [$tipo, $this->precioDe($liga, $tipo, $config)]);
    }

    /** Precio de su rareza, pero nunca igual o por debajo de lo que da fundirla. */
    public function precioDe(Liga $liga, TipoCarta $tipo, array $config): int
    {
        $precio = (int) ($config['precios'][$tipo->rareza] ?? $config['precios']['Rara']);

        return max($precio, $this->forja->valorDe($liga, $tipo) + 1);
    }

    private function elegirUna(Collection $catalogo, string $rareza, array $usadas, Collection $salidas): ?TipoCarta
    {
        // Si no hay de esa rareza, se baja un escalón (Legendaria → Rara → Poco común).
        $orden = ['Legendaria' => ['Legendaria', 'Rara', 'PocoComun'], 'Rara' => ['Rara', 'PocoComun'], 'PocoComun' => ['PocoComun', 'Rara']][$rareza];

        foreach ($orden as $r) {
            $candidatas = $catalogo->where('rareza', $r)->whereNotIn('id', $usadas)->values();
            if ($candidatas->isEmpty()) {
                continue;
            }

            $pesos = $candidatas->map(fn ($t) => 1 / (1 + (int) ($salidas[$t->id] ?? 0)));
            $tirada = mt_rand() / mt_getrandmax() * $pesos->sum();

            foreach ($candidatas as $i => $tipo) {
                $tirada -= $pesos[$i];
                if ($tirada <= 0) {
                    return $tipo;
                }
            }

            return $candidatas->last();
        }

        return null;
    }

    // ------------------------------------------------------------------
    // Comprar

    public function comprar(Liga $liga, User $usuario, MercadoOferta $oferta): CartaUsuario
    {
        if ($liga->tipo !== 'ConExtras') {
            throw new ForjaException('Esta liga no tiene el modo Cartas.');
        }

        $config = $this->configuracion($liga);
        $mercado = $this->actual($liga);

        if (! $mercado || (int) $oferta->id_mercado !== (int) $mercado->id) {
            throw new ForjaException('Esta carta ya no está en el Mercado: se ha renovado.');
        }

        $this->forja->comprobarSitioEnMano($liga, $usuario->id);

        $carta = DB::transaction(function () use ($liga, $usuario, $oferta, $mercado, $config) {
            $saldo = $this->forja->saldoBloqueado($liga, $usuario->id);

            $idsOfertas = MercadoOferta::where('id_mercado', $mercado->id)->pluck('id');
            $compradas = MercadoCompra::whereIn('id_oferta', $idsOfertas)->where('id_usuario', $usuario->id)->pluck('id_oferta');

            if ($compradas->contains($oferta->id)) {
                throw new ForjaException('Esta carta ya la has comprado.');
            }
            if ($compradas->count() >= $config['max_compras']) {
                throw new ForjaException("En cada mercado puedes comprar como mucho {$config['max_compras']} carta(s).");
            }
            if ($saldo->puntos < $oferta->precio) {
                $faltan = $oferta->precio - $saldo->puntos;
                throw new ForjaException("Te faltan {$faltan} punto(s) para esta carta.");
            }

            $tipo = $oferta->tipoCarta;
            $carta = CartaUsuario::create([
                'id_usuario' => $usuario->id,
                'id_liga' => $liga->id,
                'id_tipo_carta' => $tipo->id,
                'jornada_obtenida' => CalendarioPartido::jornadaActualParaTemporada($liga->id_temporada),
                'obtenida_en' => now(),
                'revelada_en' => now(), // ya sabes qué compras: llega abierta
                'origen' => 'mercado',
                'estado' => 'en_mano',
            ]);

            MercadoCompra::create(['id_oferta' => $oferta->id, 'id_usuario' => $usuario->id, 'id_carta_usuario' => $carta->id, 'precio' => $oferta->precio]);
            $saldo->decrement('puntos', $oferta->precio);
            $this->forja->apuntar($liga, $usuario->id, 'mercado', -$oferta->precio, $carta->id, $tipo->nombre);

            return $carta->load('tipoCarta');
        });

        if ($carta->tipoCarta->rareza === 'Legendaria' && $config['aviso_legendaria']) {
            $this->forja->avisarLegendaria($liga, $usuario, 'en el Mercado', '🛒');
        }

        return $carta;
    }

    // ------------------------------------------------------------------

    /** Lo que ve un jugador (o el admin, sin usuario). */
    public function estado(Liga $liga, ?User $usuario): array
    {
        $config = $this->configuracion($liga);
        $mercado = $this->actual($liga);
        $proxima = $this->proximaRenovacion($liga, now());

        $ofertas = collect();
        $compradas = collect();

        if ($mercado) {
            $ofertas = $mercado->ofertas()->with('tipoCarta.categoria')->get();
            if ($usuario) {
                $compradas = MercadoCompra::whereIn('id_oferta', $ofertas->pluck('id'))->where('id_usuario', $usuario->id)->pluck('id_oferta');
            }
        }

        return [
            'activo' => $config['activo'],
            'abierto_en' => $mercado?->abierto_en?->toIso8601String(),
            'proxima_renovacion' => $proxima?->toIso8601String(),
            'proxima_renovacion_texto' => $proxima ? self::DIAS[$proxima->dayOfWeekIso].' a las '.$proxima->format('H:i') : null,
            'max_compras' => $config['max_compras'],
            'compradas' => $compradas->count(),
            'ofertas' => $ofertas->map(fn ($o) => [
                'id' => $o->id,
                'posicion' => $o->posicion,
                'precio' => (int) $o->precio,
                'valor_forja' => $this->forja->valorDe($liga, $o->tipoCarta),
                'comprada' => $compradas->contains($o->id),
                'tipo_carta' => $o->tipoCarta,
            ])->values(),
        ];
    }
}
