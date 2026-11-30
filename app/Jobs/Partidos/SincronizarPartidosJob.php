<?php

namespace App\Jobs\Partidos;

use App\Models\Arbitro;
use App\Models\CalendarioPartido;
use App\Services\FootballDataService;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SincronizarPartidosJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(FootballDataService $servicio): void
    {
        $jornadasPendientes = CalendarioPartido::whereIn('estado', ['Programado', 'Aplazado', 'En juego'])
            ->whereNotNull('id_partido_api')
            ->where('horario_estimado', '<=', now())
            ->distinct()
            ->pluck('jornada');

        foreach ($jornadasPendientes as $jornada) {
            $partidosApi = $servicio->obtenerJornada($jornada);

            foreach ($partidosApi as $partidoApi) {
                $partido = CalendarioPartido::where('id_partido_api', $partidoApi['id'])->first();

                if (! $partido) {
                    continue;
                }

                $estadoApi = $partidoApi['status'];
                $datosActualizar = ['sincronizado_en' => now()];

                $arbitroApi = collect($partidoApi['referees'] ?? [])->firstWhere('type', 'REFEREE');
                if ($arbitroApi && ! empty($arbitroApi['name'])) {
                    $datosActualizar['id_arbitro'] = Arbitro::resolverPorNombre($arbitroApi['name']);
                }

                if ($estadoApi === 'FINISHED') {
                    $datosActualizar = array_merge($datosActualizar, [
                        'estado' => 'Jugado',
                        'goles_casa' => $partidoApi['score']['fullTime']['home'],
                        'goles_fuera' => $partidoApi['score']['fullTime']['away'],
                        'minuto_partido' => null,
                    ]);
                } elseif (in_array($estadoApi, ['IN_PLAY', 'PAUSED'])) {
                    $datosActualizar = array_merge($datosActualizar, [
                        'estado' => 'En juego',
                        'goles_casa' => $partidoApi['score']['fullTime']['home'] ?? $partido->goles_casa,
                        'goles_fuera' => $partidoApi['score']['fullTime']['away'] ?? $partido->goles_fuera,
                        'minuto_partido' => $partidoApi['minute'] ?? null,
                    ]);
                } elseif (in_array($estadoApi, ['POSTPONED', 'CANCELLED', 'SUSPENDED'])) {
                    $datosActualizar['estado'] = 'Aplazado';
                } elseif (in_array($estadoApi, ['SCHEDULED', 'TIMED'])) {
                    $horarioApi = Carbon::parse($partidoApi['utcDate'])->setTimezone(config('app.timezone'));

                    // football-data aún no ha recogido el adelanto: el partido ya debería estar
                    // jugándose (hora puesta a mano en el admin) y la API lo sigue dando para
                    // dentro de días. No se le devuelve la fecha vieja: se reabriría a los
                    // pronósticos con el resultado ya sabido. Si de verdad se aplazó, saltará
                    // el aviso de partido atascado y se corrige a mano en Calendario.
                    if ($partido->horario_estimado && $partido->horario_estimado->lte(now()) && $horarioApi->gt($partido->horario_estimado->copy()->addDay())) {
                        \Illuminate\Support\Facades\Log::warning("football-data da el partido {$partido->id} para el {$horarioApi->format('d/m H:i')}, pero tenía que jugarse el {$partido->horario_estimado->format('d/m H:i')}: no se cambia su hora.");
                    } else {
                        $datosActualizar = array_merge($datosActualizar, [
                            'estado' => 'Programado',
                            'horario_estimado' => $horarioApi,
                        ]);
                    }
                }

                $acabaDeTerminar = $estadoApi === 'FINISHED' && $partido->estado !== 'Jugado';

                $partido->update($datosActualizar);

                if ($acabaDeTerminar) {
                    \App\Jobs\Partidos\SincronizarPartidoLaligaJob::dispatch($partido->id)->delay(now()->addMinutes(10));
                    \App\Jobs\Partidos\AvisarFinDePartidoJob::dispatch($partido->id);
                }
            }
        }
    }
}
