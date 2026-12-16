<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * La Forja: fundir cartas da puntos, y con puntos se compran tiradas con una rareza
 * mínima asegurada. Todo parametrizable por liga (configuracion_forja_liga).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('configuracion_forja_liga', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_liga')->unique()->constrained('ligas')->cascadeOnDelete();
            $table->unsignedSmallInteger('valor_comun')->default(1);
            $table->unsignedSmallInteger('valor_poco_comun')->default(2);
            $table->unsignedSmallInteger('valor_rara')->default(4);
            $table->unsignedSmallInteger('valor_legendaria')->default(8);
            $table->unsignedSmallInteger('precio_tirada_poco_comun')->default(4);
            $table->unsignedSmallInteger('precio_tirada_rara')->default(6);
            $table->unsignedSmallInteger('precio_tirada_legendaria')->default(10);
            $table->boolean('aviso_legendaria')->default(true);
            $table->timestamps();
        });

        // Una barra por jugador, liga y temporada: al cambiar de temporada empieza otra en 0.
        Schema::create('forja_saldos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_liga')->constrained('ligas')->cascadeOnDelete();
            $table->foreignId('id_usuario')->constrained('users')->cascadeOnDelete();
            $table->unsignedBigInteger('id_temporada')->index();
            $table->unsignedInteger('puntos')->default(0);
            $table->timestamps();
            $table->unique(['id_liga', 'id_usuario', 'id_temporada']);
        });

        // Rastro de cada punto que entra o sale de la barra.
        Schema::create('forja_movimientos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_liga')->constrained('ligas')->cascadeOnDelete();
            $table->foreignId('id_usuario')->constrained('users')->cascadeOnDelete();
            $table->unsignedBigInteger('id_temporada')->index();
            $table->string('tipo', 20); // fundir | tirada | mercado
            $table->integer('puntos');
            $table->foreignId('id_carta_usuario')->nullable()->constrained('cartas_usuario')->nullOnDelete();
            $table->string('detalle')->nullable();
            $table->timestamps();
            $table->index(['id_liga', 'id_usuario']);
        });

        // Valor especial de una carta concreta (vacío = el de su rareza).
        Schema::table('tipos_carta', function (Blueprint $table) {
            $table->unsignedSmallInteger('valor_forja')->nullable()->after('rareza');
        });
    }

    public function down(): void
    {
        Schema::table('tipos_carta', function (Blueprint $table) {
            $table->dropColumn('valor_forja');
        });
        Schema::dropIfExists('forja_movimientos');
        Schema::dropIfExists('forja_saldos');
        Schema::dropIfExists('configuracion_forja_liga');
    }
};
