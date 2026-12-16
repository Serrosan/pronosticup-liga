<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\ConfiguracionMercadoLiga;
use App\Models\Liga;
use App\Models\TipoCarta;
use App\Services\ForjaService;
use App\Services\MercadoService;
use Illuminate\Http\Request;

/**
 * Parámetros del Mercado por liga, renovarlo a mano y el valor especial de cada carta.
 * Regla de oro: el precio de cada rareza tiene que ser mayor que lo que da fundirla.
 */
class ConfiguracionMercadoAdminController extends Controller
{
    public function __construct(private MercadoService $mercado, private ForjaService $forja) {}

    public function mostrar(Liga $liga)
    {
        return response()->json(['data' => $this->datos($liga)]);
    }

    public function actualizar(Request $request, Liga $liga)
    {
        $precio = ['required', 'integer', 'min:1', 'max:999'];
        $validated = $request->validate([
            'activo' => ['required', 'boolean'],
            'precios' => ['required', 'array'],
            'precios.PocoComun' => $precio,
            'precios.Rara' => $precio,
            'precios.Legendaria' => $precio,
            'prob_legendaria' => ['required', 'integer', 'min:0', 'max:100'],
            'max_compras' => ['required', 'integer', 'min:1', 'max:3'],
            'dias' => ['required', 'array', 'min:1'],
            'dias.*' => ['integer', 'min:1', 'max:7'],
            'hora' => ['required', 'integer', 'min:0', 'max:23'],
            'aviso_legendaria' => ['required', 'boolean'],
        ]);

        $valores = $this->forja->configuracion($liga)['valores'];
        foreach (['PocoComun', 'Rara', 'Legendaria'] as $rareza) {
            if ((int) $validated['precios'][$rareza] <= $valores[$rareza]) {
                $nombre = ForjaService::nombreRareza($rareza);
                $minimo = $valores[$rareza] + 1;

                return response()->json([
                    'message' => "Una {$nombre} da {$valores[$rareza]} punto(s) al fundirla: en el Mercado tiene que costar más (mínimo {$minimo}).",
                ], 422);
            }
        }

        ConfiguracionMercadoLiga::updateOrCreate(['id_liga' => $liga->id], [
            'activo' => $validated['activo'],
            'precio_poco_comun' => $validated['precios']['PocoComun'],
            'precio_rara' => $validated['precios']['Rara'],
            'precio_legendaria' => $validated['precios']['Legendaria'],
            'prob_legendaria' => $validated['prob_legendaria'],
            'max_compras' => $validated['max_compras'],
            'dias' => implode(',', MercadoService::diasDe(implode(',', $validated['dias']))),
            'hora' => $validated['hora'],
            'aviso_legendaria' => $validated['aviso_legendaria'],
        ]);

        return response()->json(['message' => 'Configuración del Mercado guardada.', 'data' => $this->datos($liga)]);
    }

    public function renovar(Liga $liga)
    {
        if ($liga->tipo !== 'ConExtras') {
            return response()->json(['message' => 'Esta liga no tiene el modo Cartas.'], 422);
        }

        $nuevo = $this->mercado->renovar($liga);

        if (! $nuevo) {
            return response()->json(['message' => 'No hay cartas activas para montar un mercado.'], 422);
        }

        return response()->json(['message' => '🛒 Mercado renovado: los jugadores ya tienen las cartas nuevas y un aviso.', 'data' => $this->datos($liga)]);
    }

    /** Valor especial al fundir una carta concreta (vacío = el de su rareza). */
    public function valorForja(Request $request, TipoCarta $tipoCarta)
    {
        $validated = $request->validate(['valor_forja' => ['nullable', 'integer', 'min:1', 'max:999']]);

        $tipoCarta->forceFill(['valor_forja' => $validated['valor_forja'] ?? null])->save();

        return response()->json(['message' => "Valor de «{$tipoCarta->nombre}» guardado.", 'data' => ['valor_forja' => $tipoCarta->valor_forja]]);
    }

    private function datos(Liga $liga): array
    {
        $config = $this->mercado->configuracion($liga);

        return array_merge($config, [
            'valores_forja' => $this->forja->configuracion($liga)['valores'],
            'mercado_actual' => $this->mercado->estado($liga, null),
        ]);
    }
}
