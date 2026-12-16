<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\ForjaException;
use App\Http\Controllers\Controller;
use App\Models\CartaUsuario;
use App\Services\ForjaService;
use Illuminate\Http\Request;

/** La Forja del jugador: su barra de puntos, fundir cartas y comprar tiradas. */
class ForjaController extends Controller
{
    public function __construct(private ForjaService $forja) {}

    public function estado(Request $request)
    {
        $liga = $request->user()->ligaActiva;

        if (! $liga) {
            return response()->json(['message' => 'No tienes ninguna liga activa.'], 409);
        }

        if ($liga->tipo !== 'ConExtras') {
            return response()->json(['data' => ['activo' => false]]);
        }

        $config = $this->forja->configuracion($liga);
        $saldo = $this->forja->saldo($liga, $request->user()->id);

        $manoLlena = false;
        try {
            $this->forja->comprobarSitioEnMano($liga, $request->user()->id);
        } catch (ForjaException) {
            $manoLlena = true;
        }

        return response()->json(['data' => [
            'activo' => true,
            'saldo' => $saldo,
            'mano_llena' => $manoLlena,
            'valores' => $config['valores'],
            'tiradas' => collect(ForjaService::TIRADAS)->map(fn ($minima) => [
                'rareza_minima' => $minima,
                'nombre' => ForjaService::nombreRareza($minima).($minima === 'Legendaria' ? ' asegurada' : ' o mejor'),
                'precio' => $config['precios_tirada'][$minima],
                'probabilidades' => $this->forja->probabilidadesTirada($liga, $minima),
                'alcanza' => $saldo >= $config['precios_tirada'][$minima],
            ])->values(),
        ]]);
    }

    public function fundir(Request $request, CartaUsuario $cartaUsuario)
    {
        $liga = $request->user()->ligaActiva;

        if (! $liga) {
            return response()->json(['message' => 'No tienes ninguna liga activa.'], 409);
        }

        try {
            $r = $this->forja->fundir($liga, $request->user(), $cartaUsuario);
        } catch (ForjaException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => "🔥 {$r['carta']} fundida: +{$r['puntos']} punto(s). Tienes {$r['saldo']}.",
            'data' => ['puntos' => $r['puntos'], 'saldo' => $r['saldo']],
        ]);
    }

    public function tirada(Request $request)
    {
        $liga = $request->user()->ligaActiva;

        if (! $liga) {
            return response()->json(['message' => 'No tienes ninguna liga activa.'], 409);
        }

        $validated = $request->validate([
            'rareza_minima' => ['required', 'in:'.implode(',', ForjaService::TIRADAS)],
        ]);

        try {
            $carta = $this->forja->tirar($liga, $request->user(), $validated['rareza_minima']);
        } catch (ForjaException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => '🔨 ¡Tirada hecha! Tienes un sobre nuevo: ábrelo para ver qué ha salido.',
            'data' => ['id' => $carta->id, 'saldo' => $this->forja->saldo($liga, $request->user()->id)],
        ]);
    }
}
