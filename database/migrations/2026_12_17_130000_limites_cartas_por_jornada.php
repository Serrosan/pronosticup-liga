<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Cuántas Jugadas y cuántas Faltas se pueden jugar por jornada, ahora por liga
 * (antes fijo: 2 y 1). Las ligas con cartas pasan a 3 Jugadas; las Faltas siguen en 1.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ligas', function (Blueprint $table) {
            $table->unsignedTinyInteger('max_jugadas_jornada')->default(2)->after('tope_mano_cartas');
            $table->unsignedTinyInteger('max_faltas_jornada')->default(1)->after('max_jugadas_jornada');
        });

        DB::table('ligas')->where('tipo', 'ConExtras')->update(['max_jugadas_jornada' => 3]);

        if (Schema::hasTable('actualizaciones') && ! DB::table('actualizaciones')->where('slug', '3-jugadas-por-jornada')->exists()) {
            DB::table('actualizaciones')->insert([
                'slug' => '3-jugadas-por-jornada',
                'tipo' => 'hecho',
                'fecha' => '2026-12-17',
                'emoji' => '⚡',
                'titulo' => 'Ahora 3 Jugadas por jornada',
                'intro' => null,
                'entra_en_vigor' => null,
                'puntos' => json_encode([
                    'En cada jornada puedes jugar hasta 3 Jugadas (antes 2). Las Faltas siguen siendo 1 por jornada.',
                    'Con la Forja y el Mercado vas a tener más cartas buenas en la mano: así puedes usarlas.',
                ], JSON_UNESCAPED_UNICODE),
                'notas' => json_encode([], JSON_UNESCAPED_UNICODE),
                'publicada' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('ligas', function (Blueprint $table) {
            $table->dropColumn(['max_jugadas_jornada', 'max_faltas_jornada']);
        });
        DB::table('actualizaciones')->where('slug', '3-jugadas-por-jornada')->delete();
    }
};
