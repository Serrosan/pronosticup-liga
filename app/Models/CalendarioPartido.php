<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CalendarioPartido extends Model
{
    use HasFactory;

    protected $table = 'calendariopartidos';

    protected $fillable = [
        'id_temporada', 'id_equipo_local', 'id_equipo_visitante', 'id_estadio',
        'jornada', 'horario_estimado', 'horario_oficial', 'id_arbitro',
        'goles_casa', 'goles_fuera', 'estado', 'asistencia', 'id_externo_api',
        'video_resumen_url', 'sincronizado_en', 'minuto_partido',
    ];

    public function equipoLocal()
    {
        return $this->belongsTo(Equipo::class, 'id_equipo_local');
    }

    public function equipoVisitante()
    {
        return $this->belongsTo(Equipo::class, 'id_equipo_visitante');
    }

    public function estadio()
    {
        return $this->belongsTo(Estadio::class, 'id_estadio');
    }

    public function arbitro()
    {
        return $this->belongsTo(Arbitro::class, 'id_arbitro');
    }

    protected function casts(): array
    {
        return [
            'horario_estimado' => 'datetime',
            'horario_oficial' => 'datetime',
            'sincronizado_en' => 'datetime',
        ];
    }

    /**
     * Comprueba si una jornada está bloqueada para pronósticos/goleadores.
     * Ignora partidos "atípicos" (adelantados o aplazados) que caigan muy lejos
     * en el tiempo del grueso principal de la jornada, usando la mediana de
     * horarios como referencia — así un partido jugado 2 semanas antes que el
     * resto no bloquea al resto de la jornada.
     */
    public static function jornadaBloqueada(int $idTemporada, int $jornada): bool
    {
        $partidos = self::where('id_temporada', $idTemporada)
            ->where('jornada', $jornada)
            ->get();

        if ($partidos->isEmpty()) {
            return false;
        }

        $timestamps = $partidos->pluck('horario_estimado')
            ->filter()
            ->map(fn ($h) => $h->timestamp)
            ->sort()
            ->values();

        if ($timestamps->isEmpty()) {
            return $partidos->contains(fn ($p) => $p->estado !== 'Programado');
        }

        $medianTimestamp = $timestamps[intdiv($timestamps->count(), 2)];
        $ventanaSegundos = 5 * 24 * 60 * 60; // 5 días de margen

        $partidosPrincipales = $partidos->filter(function ($p) use ($medianTimestamp, $ventanaSegundos) {
            if (! $p->horario_estimado) {
                return true;
            }
            return abs($p->horario_estimado->timestamp - $medianTimestamp) <= $ventanaSegundos;
        });

        return $partidosPrincipales->contains(fn ($p) => $p->estado !== 'Programado');
    }

    /**
     * La jornada "actual" para efectos de reparto de Cartas — la más baja que
     * aún tenga algún partido pendiente de jugarse. Si toda la temporada ya
     * se jugó, cae en la jornada 1 por seguridad (nunca debería pasar en la
     * práctica, pero evita un valor null propagándose a otro sitio).
     */
    public static function jornadaActualParaTemporada(int $idTemporada): int
    {
        return self::where('id_temporada', $idTemporada)
            ->whereIn('estado', ['Programado', 'Aplazado', 'En juego'])
            ->orderBy('jornada')
            ->value('jornada') ?? 1;
    }

    /**
     * La próxima jornada por jugar: la del primer partido pendiente que NO sea
     * un descolgado de su jornada. Un aplazado que se juega semanas después
     * (p. ej. uno de la jornada 6 colocado entre la 9 y la 10) no debe hacer
     * que "la próxima jornada" vuelva a ser la 6: las Jugadas quedarían
     * bloqueadas y las Faltas se apuntarían a una jornada ya pasada.
     *
     * Si solo quedan descolgados por jugar, manda el primero (no hay otra).
     */
    public static function proximaJornadaPorJugar(int $idTemporada): ?int
    {
        $pendientes = self::where('id_temporada', $idTemporada)
            ->whereIn('estado', ['Programado', 'En juego'])
            ->orderBy('horario_estimado')
            ->get();

        foreach ($pendientes as $partido) {
            if (! $partido->estaDescolgadoDeSuJornada()) {
                return (int) $partido->jornada;
            }
        }

        $primero = $pendientes->first();

        return $primero ? (int) $primero->jornada : null;
    }

    /**
     * ¿Este partido cae a más de 5 días del grueso de su jornada? Misma regla
     * (mediana de horarios ± 5 días) que ya usa jornadaBloqueada().
     */
    public function estaDescolgadoDeSuJornada(): bool
    {
        if (! $this->horario_estimado) {
            return false;
        }

        $timestamps = self::where('id_temporada', $this->id_temporada)
            ->where('jornada', $this->jornada)
            ->whereNotNull('horario_estimado')
            ->get()
            ->map(fn ($p) => $p->horario_estimado->timestamp)
            ->sort()
            ->values();

        if ($timestamps->isEmpty()) {
            return false;
        }

        $mediana = $timestamps[intdiv($timestamps->count(), 2)];
        $ventanaSegundos = 5 * 24 * 60 * 60;

        return abs($this->horario_estimado->timestamp - $mediana) > $ventanaSegundos;
    }

    /**
     * ¿Se puede pronosticar todavía ESTE partido? Solo si está "Programado" y no ha
     * llegado su hora. Va además de jornadaBloqueada(): un partido adelantado
     * (descolgado) no bloquea su jornada, pero él sí queda cerrado al empezar.
     */
    public function admitePronosticos(): bool
    {
        if ($this->estado !== 'Programado') {
            return false;
        }

        // Su hora ya pasada lo cierra solo si es un adelantado: en una jornada normal
        // manda el estado (las horas provisionales de las 00:00 no cierran nada).
        if ($this->horario_estimado && $this->horario_estimado->lte(now())) {
            return ! $this->esAdelantadoDeSuJornada();
        }

        return true;
    }

    /**
     * Ids de los partidos ADELANTADOS de una jornada (todos los partidos pasados son de
     * la misma jornada): caen más de 5 días antes del grueso, como los dos de la J23
     * jugados el 02/12. Misma regla de la mediana que jornadaBloqueada().
     */
    public static function idsAdelantados(\Illuminate\Support\Collection $partidosDeUnaJornada): \Illuminate\Support\Collection
    {
        $timestamps = $partidosDeUnaJornada->pluck('horario_estimado')->filter()->map(fn ($h) => $h->timestamp)->sort()->values();

        if ($timestamps->isEmpty()) {
            return collect();
        }

        $mediana = $timestamps[intdiv($timestamps->count(), 2)];

        return $partidosDeUnaJornada
            ->filter(fn ($p) => $p->horario_estimado && $p->horario_estimado->timestamp < $mediana - 5 * 24 * 60 * 60)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->values();
    }

    /** ¿Este partido se juega más de 5 días ANTES que el grueso de su jornada? */
    public function esAdelantadoDeSuJornada(): bool
    {
        $deSuJornada = self::where('id_temporada', $this->id_temporada)->where('jornada', $this->jornada)->get(['id', 'horario_estimado']);

        return self::idsAdelantados($deSuJornada)->contains((int) $this->id);
    }

    /** ¿Ha empezado ya (o se ha jugado)? Un aplazado o un programado futuro, no. */
    public function haEmpezado(): bool
    {
        if (in_array($this->estado, ['En juego', 'Jugado'], true)) {
            return true;
        }

        return $this->estado === 'Programado' && ! $this->admitePronosticos();
    }

    /**
     * Equipos cuyo partido de esa jornada ya ha empezado: de ellos no se pueden elegir
     * goleadores (se sabría ya quién marcó). Con una jornada normal da igual, porque al
     * empezar el primer partido la jornada entera se bloquea; importa con los adelantados.
     *
     * @return array<int,int>
     */
    public static function equiposConPartidoEmpezado(int $idTemporada, int $jornada): array
    {
        return self::where('id_temporada', $idTemporada)
            ->where('jornada', $jornada)
            ->get()
            ->filter(fn ($p) => $p->haEmpezado())
            ->flatMap(fn ($p) => [(int) $p->id_equipo_local, (int) $p->id_equipo_visitante])
            ->unique()
            ->values()
            ->all();
    }

    /** Columna del equipo actual en la tabla de jugadores (null si no hay ninguna conocida). */
    public static function columnaEquipoDeJugador(): ?string
    {
        static $columna = false;

        if ($columna === false) {
            $columna = collect(['id_equipo', 'id_equipo_actual'])
                ->first(fn ($c) => \Illuminate\Support\Facades\Schema::hasColumn('jugadores', $c));
        }

        return $columna;
    }

    /**
     * El próximo partido por empezar SIN contar los descolgados de su jornada: un
     * adelantado de la J23 jugado en plena J15 no hace que "la próxima jornada" sea la 23.
     * Si solo quedan descolgados, el primero.
     */
    public static function proximoPartidoPorEmpezar(int $idTemporada): ?self
    {
        $pendientes = self::where('id_temporada', $idTemporada)
            ->where('estado', 'Programado')
            ->orderBy('horario_estimado')
            ->get();

        return $pendientes->first(fn ($p) => ! $p->estaDescolgadoDeSuJornada()) ?? $pendientes->first();
    }
}