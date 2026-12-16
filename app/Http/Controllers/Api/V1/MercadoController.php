<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\ForjaException;
use App\Http\Controllers\Controller;
use App\Models\MercadoOferta;
use App\Services\ForjaService;
use App\Services\MercadoService;
use Illuminate\Http\Request;

/** El Mercado del jugador: las 3 cartas de esta tanda y comprarlas con puntos de Forja. */
class MercadoController extends Controller
{
    public function __construct(private MercadoService $mercado, private ForjaService $forja) {}

    public function estado(Request $request)
    {
        $liga = $request->user()->ligaActiva;

        if (! $liga) {
            return response()->json(['message' => 'No tienes ninguna liga activa.'], 409);
        }

        if ($liga->tipo !== 'ConExtras') {
            return response()->json(['data' => ['activo' => false]]);
        }

        $manoLlena = false;
        try {
            $this->forja->comprobarSitioEnMano($liga, $request->user()->id);
        } catch (ForjaException) {
            $manoLlena = true;
        }

        return response()->json(['data' => array_merge($this->mercado->estado($liga, $request->user()), [
            'saldo' => $this->forja->saldo($liga, $request->user()->id),
            'mano_llena' => $manoLlena,
        ])]);
    }

    public function comprar(Request $request, MercadoOferta $oferta)
    {
        $liga = $request->user()->ligaActiva;

        if (! $liga) {
            return response()->json(['message' => 'No tienes ninguna liga activa.'], 409);
        }

        try {
            $carta = $this->mercado->comprar($liga, $request->user(), $oferta);
        } catch (ForjaException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => "🛒 ¡{$carta->tipoCarta->nombre} ya está en tu mano!",
            'data' => ['id' => $carta->id, 'saldo' => $this->forja->saldo($liga, $request->user()->id)],
        ]);
    }
}
