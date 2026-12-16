<?php

namespace App\Services;

use App\Exceptions\ForjaException;
use App\Models\CalendarioPartido;
use App\Models\CartaUsuario;
use App\Models\CategoriaCarta;
use App\Models\ConfiguracionForjaLiga;
use App\Models\ForjaMovimiento;
use App\Models\ForjaSaldo;
use App\Models\Liga;
use App\Models\Novedad;
use App\Models\TipoCarta;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * La Forja (ver el manual «La Forja y el Mercado»):
 *  - fundir una carta de la mano da puntos según su rareza (o su valor especial);
 *  - con puntos se compra una tirada con una rareza mínima asegurada, que llega como sobre.
 *
 * Regla de oro: ninguna compra cuesta lo mismo o menos que lo que vale, de media,
 * lo que te llevas. Así no se puede fundir y comprar en bucle. La pantalla del admin
 * no deja guardar precios que la rompan (valorMedioTirada()).
 */
class ForjaService
{
    public const RAREZAS = ['Comun', 'PocoComun', 'Rara', 'Legendaria'];

    /** Las tiradas que se venden, por su rareza mínima. */
    public const TIRADAS = ['PocoComun', 'Rara', 'Legendaria'];

    public const POR_DEFECTO = [
        'valores' => ['Comun' => 1, 'PocoComun' => 2, 'Rara' => 4, 'Legendaria' => 8],
        'precios_tirada' => ['PocoComun' => 4, 'Rara' => 6, 'Legendaria' => 10],
        'aviso_legendaria' => true,
    ];

    /** @var array<int,array> configuración ya leída, por liga */
    private array $configuraciones = [];

    public function __construct(private SorteoCartasService $sorteo, private TiradaCartasService $tiradas) {}

    // ------------------------------------------------------------------
    // Configuración y valores

    /** @return array{valores:array<string,int>,precios_tirada:array<string,int>,aviso_legendaria:bool} */
    public function configuracion(Liga $liga): array
    {
        if (isset($this->configuraciones[$liga->id])) {
            return $this->configuraciones[$liga->id];
        }

        $fila = ConfiguracionForjaLiga::where('id_liga', $liga->id)->first();

        return $this->configuraciones[$liga->id] = $fila ? [
            'valores' => [
                'Comun' => (int) $fila->valor_comun,
                'PocoComun' => (int) $fila->valor_poco_comun,
                'Rara' => (int) $fila->valor_rara,
                'Legendaria' => (int) $fila->valor_legendaria,
            ],
            'precios_tirada' => [
                'PocoComun' => (int) $fila->precio_tirada_poco_comun,
                'Rara' => (int) $fila->precio_tirada_rara,
                'Legendaria' => (int) $fila->precio_tirada_legendaria,
            ],
            'aviso_legendaria' => (bool) $fila->aviso_legendaria,
        ] : self::POR_DEFECTO;
    }

    public function olvidarConfiguracion(Liga $liga): void
    {
        unset($this->configuraciones[$liga->id]);
    }

    /** Puntos que da fundir una carta de este tipo: su valor especial o el de su rareza. */
    public function valorDe(Liga $liga, TipoCarta $tipo): int
    {
        return (int) ($tipo->valor_forja ?? $this->configuracion($liga)['valores'][$tipo->rareza] ?? 1);
    }

    public function saldo(Liga $liga, int $idUsuario): int
    {
        return (int) (ForjaSaldo::where('id_liga', $liga->id)
            ->where('id_usuario', $idUsuario)
            ->where('id_temporada', $liga->id_temporada)
            ->value('puntos') ?? 0);
    }

    /**
     * Probabilidad (en %) de cada rareza en una tirada con esa rareza mínima: las de la
     * liga, quitando las de debajo y repartiendo lo que queda. La categoría sale al azar,
     * así que es la media de las categorías activas.
     *
     * @param  array<int,array<string,int>>|null  $porcentajesPorCategoria  para previsualizar otros porcentajes
     * @return array<string,float>
     */
    public function probabilidadesTirada(Liga $liga, string $minima, ?array $porcentajesPorCategoria = null): array
    {
        $categorias = CategoriaCarta::where('activa', true)->pluck('id');
        $suma = array_fill_keys($this->rarezasDesde($minima), 0.0);

        if ($categorias->isEmpty()) {
            return array_map(fn () => 0.0, $suma);
        }

        foreach ($categorias as $idCategoria) {
            $porcentajes = $porcentajesPorCategoria[$idCategoria] ?? $this->tiradas->porcentajesDeLaLiga($liga->id, $idCategoria);
            $filtrados = $this->filtrar($porcentajes, $minima);
            $total = array_sum($filtrados);

            foreach ($filtrados as $rareza => $p) {
                $suma[$rareza] += $total > 0 ? $p / $total * 100 : 0;
            }
        }

        return array_map(fn ($v) => round($v / $categorias->count(), 1), $suma);
    }

    /** Lo que vale de media, en puntos de fundir, lo que sale en esa tirada. */
    public function valorMedioTirada(Liga $liga, string $minima, ?array $valores = null, ?array $porcentajesPorCategoria = null): float
    {
        $valores ??= $this->configuracion($liga)['valores'];
        $medio = 0.0;

        foreach ($this->probabilidadesTirada($liga, $minima, $porcentajesPorCategoria) as $rareza => $pct) {
            $medio += $pct / 100 * ($valores[$rareza] ?? 0);
        }

        return round($medio, 2);
    }

    // ------------------------------------------------------------------
    // Fundir

    /** @return array{puntos:int,saldo:int,carta:string} */
    public function fundir(Liga $liga, User $usuario, CartaUsuario $carta): array
    {
        $this->comprobarLiga($liga);

        return DB::transaction(function () use ($liga, $usuario, $carta) {
            $carta = CartaUsuario::whereKey($carta->id)->lockForUpdate()->with('tipoCarta')->first();

            if (! $carta || (int) $carta->id_usuario !== (int) $usuario->id || (int) $carta->id_liga !== (int) $liga->id) {
                throw new ForjaException('Esta carta no es tuya.');
            }
            if ($carta->estado !== 'en_mano') {
                throw new ForjaException('Esta carta ya no está en tu mano.');
            }
            if (! $carta->revelada_en) {
                throw new ForjaException('Abre el sobre antes de fundir la carta.');
            }

            $puntos = $this->valorDe($liga, $carta->tipoCarta);
            $carta->update(['estado' => 'fundida']);

            $saldo = $this->saldoBloqueado($liga, $usuario->id);
            $saldo->increment('puntos', $puntos);

            $this->apuntar($liga, $usuario->id, 'fundir', $puntos, $carta->id, $carta->tipoCarta->nombre);

            return ['puntos' => $puntos, 'saldo' => (int) $saldo->fresh()->puntos, 'carta' => $carta->tipoCarta->nombre];
        });
    }

    // ------------------------------------------------------------------
    // Tirada con rareza asegurada

    public function tirar(Liga $liga, User $usuario, string $minima): CartaUsuario
    {
        $this->comprobarLiga($liga);

        if (! in_array($minima, self::TIRADAS, true)) {
            throw new ForjaException('Esa tirada no existe.');
        }

        $this->comprobarSitioEnMano($liga, $usuario->id);
        $precio = $this->configuracion($liga)['precios_tirada'][$minima];

        $carta = DB::transaction(function () use ($liga, $usuario, $minima, $precio) {
            $saldo = $this->saldoBloqueado($liga, $usuario->id);

            if ($saldo->puntos < $precio) {
                $faltan = $precio - $saldo->puntos;
                throw new ForjaException("Te faltan {$faltan} punto(s) para esta tirada.");
            }

            $tipo = $this->sortear($liga, $minima);

            if (! $tipo) {
                throw new ForjaException('Ahora mismo no hay cartas de esa rareza en el catálogo.');
            }

            $carta = CartaUsuario::create([
                'id_usuario' => $usuario->id,
                'id_liga' => $liga->id,
                'id_tipo_carta' => $tipo->id,
                'jornada_obtenida' => CalendarioPartido::jornadaActualParaTemporada($liga->id_temporada),
                'obtenida_en' => now(),
                'revelada_en' => null, // llega como sobre, con su animación
                'origen' => 'forja',
                'estado' => 'en_mano',
            ]);

            $saldo->decrement('puntos', $precio);
            $this->apuntar($liga, $usuario->id, 'tirada', -$precio, $carta->id, 'Tirada '.self::nombreRareza($minima).' o mejor');

            return $carta->load('tipoCarta');
        });

        if ($carta->tipoCarta->rareza === 'Legendaria' && $this->configuracion($liga)['aviso_legendaria']) {
            $this->avisarLegendaria($liga, $usuario, 'en la Forja');
        }

        return $carta;
    }

    // ------------------------------------------------------------------

    public static function nombreRareza(string $rareza): string
    {
        return ['Comun' => 'Común', 'PocoComun' => 'Poco común', 'Rara' => 'Rara', 'Legendaria' => 'Legendaria'][$rareza] ?? $rareza;
    }

    /** Novedad de la liga, sin decir qué carta: da pique sin revelar la mano. */
    public function avisarLegendaria(Liga $liga, User $usuario, string $donde, string $emoji = '🔨'): void
    {
        $nombre = $usuario->nombre_visible ?? $usuario->name;

        Novedad::create([
            'id_liga' => $liga->id,
            'titulo' => "{$nombre} ha conseguido una carta Legendaria {$donde}",
            'enlace' => '/mis-cartas',
            'emoji' => $emoji,
            'activa' => true,
        ]);
    }

    public function comprobarSitioEnMano(Liga $liga, int $idUsuario): void
    {
        $enMano = CartaUsuario::where('id_liga', $liga->id)->where('id_usuario', $idUsuario)->where('estado', 'en_mano')->count();

        if ($enMano >= ($liga->tope_mano_cartas ?? 8)) {
            throw new ForjaException('Tu mano está llena: juega o funde alguna carta antes.');
        }
    }

    public function saldoBloqueado(Liga $liga, int $idUsuario): ForjaSaldo
    {
        $saldo = ForjaSaldo::firstOrCreate(
            ['id_liga' => $liga->id, 'id_usuario' => $idUsuario, 'id_temporada' => $liga->id_temporada],
            ['puntos' => 0]
        );

        return ForjaSaldo::whereKey($saldo->id)->lockForUpdate()->first();
    }

    public function apuntar(Liga $liga, int $idUsuario, string $tipo, int $puntos, ?int $idCarta, ?string $detalle): void
    {
        ForjaMovimiento::create([
            'id_liga' => $liga->id,
            'id_usuario' => $idUsuario,
            'id_temporada' => $liga->id_temporada,
            'tipo' => $tipo,
            'puntos' => $puntos,
            'id_carta_usuario' => $idCarta,
            'detalle' => $detalle,
        ]);
    }

    private function comprobarLiga(Liga $liga): void
    {
        if ($liga->tipo !== 'ConExtras') {
            throw new ForjaException('Esta liga no tiene el modo Cartas.');
        }
    }

    /** Categoría al azar y, dentro, rareza >= la mínima con las probabilidades de la liga. */
    private function sortear(Liga $liga, string $minima): ?TipoCarta
    {
        $categorias = CategoriaCarta::where('activa', true)->get()->shuffle();

        foreach ($categorias as $categoria) {
            $filtrados = $this->filtrar($this->tiradas->porcentajesDeLaLiga($liga->id, $categoria->id), $minima);

            if (array_sum($filtrados) <= 0) {
                $filtrados = [$minima => 100];
            }

            if ($tipo = $this->sorteo->elegirCartaAlAzar($categoria->id, $filtrados)) {
                return $tipo;
            }
        }

        return null;
    }

    /** @return array<string,int> solo las rarezas >= $minima con algo de probabilidad */
    private function filtrar(array $porcentajes, string $minima): array
    {
        $resultado = [];

        foreach ($this->rarezasDesde($minima) as $rareza) {
            if (($porcentajes[$rareza] ?? 0) > 0) {
                $resultado[$rareza] = (int) $porcentajes[$rareza];
            }
        }

        return $resultado;
    }

    /** @return array<int,string> */
    private function rarezasDesde(string $minima): array
    {
        return array_slice(self::RAREZAS, (int) array_search($minima, self::RAREZAS, true));
    }
}
