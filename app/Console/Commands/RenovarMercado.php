<?php

namespace App\Console\Commands;

use App\Models\Liga;
use App\Models\Temporada;
use App\Services\MercadoService;
use Illuminate\Console\Command;

/**
 * Se lanza cada hora. Abre un Mercado nuevo en cada liga con Cartas cuando hoy es uno
 * de sus días, ya es su hora y todavía no se ha abierto ninguno hoy.
 */
class RenovarMercado extends Command
{
    protected $signature = 'cartas:renovar-mercado {--liga= : Solo esta liga} {--forzar : Abrir uno ya, sea el día que sea}';

    protected $description = 'Renueva el Mercado de cartas de las ligas que toque';

    public function handle(MercadoService $mercado): int
    {
        $idTemporada = (int) Temporada::orderByDesc('fecha_inicio')->value('id');

        $ligas = Liga::where('tipo', 'ConExtras')
            ->when($this->option('liga'), fn ($q, $id) => $q->whereKey($id), fn ($q) => $q->where('id_temporada', $idTemporada))
            ->get();

        foreach ($ligas as $liga) {
            if (! $this->option('forzar') && ! $mercado->tocaRenovar($liga, now())) {
                continue;
            }

            $nuevo = $mercado->renovar($liga);
            $this->info($nuevo ? "{$liga->nombre}: mercado nuevo #{$nuevo->id}" : "{$liga->nombre}: no hay cartas para el mercado");
        }

        return self::SUCCESS;
    }
}
