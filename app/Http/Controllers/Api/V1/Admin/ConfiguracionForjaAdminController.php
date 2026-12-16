<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\ConfiguracionForjaLiga;
use App\Models\Liga;
use App\Services\ForjaService;
use Illuminate\Http\Request;

/**
 * Parámetros de la Forja por liga. Al guardar comprueba la regla de oro: cada tirada
 * cuesta más de lo que vale, de media, lo que sale (con las probabilidades de la liga).
 */
class ConfiguracionForjaAdminController extends Controller
{
    public function __construct(private ForjaService $forja) {}

    public function mostrar(Liga $liga)
    {
        return response()->json(['data' => $this->datos($liga)]);
    }

    public function actualizar(Request $request, Liga $liga)
    {
        $reglaNumero = ['required', 'integer', 'min:1', 'max:999'];
        $validated = $request->validate([
            'valores' => ['required', 'array'],
            'valores.Comun' => $reglaNumero,
            'valores.PocoComun' => $reglaNumero,
            'valores.Rara' => $reglaNumero,
            'valores.Legendaria' => $reglaNumero,
            'precios_tirada' => ['required', 'array'],
            'precios_tirada.PocoComun' => $reglaNumero,
            'precios_tirada.Rara' => $reglaNumero,
            'precios_tirada.Legendaria' => $reglaNumero,
            'aviso_legendaria' => ['required', 'boolean'],
        ]);

        foreach (ForjaService::TIRADAS as $minima) {
            $medio = $this->forja->valorMedioTirada($liga, $minima, $validated['valores']);
            $precio = (int) $validated['precios_tirada'][$minima];

            if ($precio <= $medio) {
                $minimo = (int) floor($medio) + 1;
                $nombre = ForjaService::nombreRareza($minima);

                return response()->json([
                    'message' => "La tirada «{$nombre}» cuesta {$precio} y de media da ".number_format($medio, 1, ',', '')." puntos: tiene que costar más (mínimo {$minimo}). Si no, se podría fundir y comprar en bucle.",
                ], 422);
            }
        }

        ConfiguracionForjaLiga::updateOrCreate(['id_liga' => $liga->id], [
            'valor_comun' => $validated['valores']['Comun'],
            'valor_poco_comun' => $validated['valores']['PocoComun'],
            'valor_rara' => $validated['valores']['Rara'],
            'valor_legendaria' => $validated['valores']['Legendaria'],
            'precio_tirada_poco_comun' => $validated['precios_tirada']['PocoComun'],
            'precio_tirada_rara' => $validated['precios_tirada']['Rara'],
            'precio_tirada_legendaria' => $validated['precios_tirada']['Legendaria'],
            'aviso_legendaria' => $validated['aviso_legendaria'],
        ]);
        $this->forja->olvidarConfiguracion($liga);

        return response()->json(['message' => 'Configuración de la Forja guardada.', 'data' => $this->datos($liga)]);
    }

    private function datos(Liga $liga): array
    {
        $config = $this->forja->configuracion($liga);

        return [
            'valores' => $config['valores'],
            'precios_tirada' => $config['precios_tirada'],
            'aviso_legendaria' => $config['aviso_legendaria'],
            // Para ver la regla de oro con las probabilidades de rareza de la liga de ahora.
            'tiradas' => collect(ForjaService::TIRADAS)->map(function ($minima) use ($liga, $config) {
                $medio = $this->forja->valorMedioTirada($liga, $minima);

                return [
                    'rareza_minima' => $minima,
                    'probabilidades' => $this->forja->probabilidadesTirada($liga, $minima),
                    'valor_medio' => $medio,
                    'cumple' => $config['precios_tirada'][$minima] > $medio,
                ];
            })->values(),
        ];
    }
}
