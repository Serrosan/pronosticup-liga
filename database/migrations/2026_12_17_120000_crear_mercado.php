<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * El Mercado: 3 cartas con precio (en puntos de Forja), las mismas para toda la liga,
 * que cada jugador compra en su propio mercado. Se renueva solo los días configurados.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('configuracion_mercado_liga', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_liga')->unique()->constrained('ligas')->cascadeOnDelete();
            $table->boolean('activo')->default(true);
            $table->unsignedSmallInteger('precio_poco_comun')->default(5);
            $table->unsignedSmallInteger('precio_rara')->default(8);
            $table->unsignedSmallInteger('precio_legendaria')->default(13);
            $table->unsignedTinyInteger('prob_legendaria')->default(25); // % de que el 3er hueco sea Legendaria
            $table->unsignedTinyInteger('max_compras')->default(2);
            $table->string('dias', 20)->default('1,4'); // ISO: 1 lunes … 7 domingo
            $table->unsignedTinyInteger('hora')->default(10);
            $table->boolean('aviso_legendaria')->default(true);
            $table->timestamps();
        });

        Schema::create('mercados', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_liga')->constrained('ligas')->cascadeOnDelete();
            $table->unsignedBigInteger('id_temporada')->index();
            $table->timestamp('abierto_en');
            $table->timestamps();
            $table->index(['id_liga', 'abierto_en']);
        });

        Schema::create('mercado_ofertas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_mercado')->constrained('mercados')->cascadeOnDelete();
            $table->unsignedTinyInteger('posicion');
            $table->foreignId('id_tipo_carta')->constrained('tipos_carta')->cascadeOnDelete();
            $table->string('rareza', 20);
            $table->unsignedSmallInteger('precio');
            $table->timestamps();
        });

        Schema::create('mercado_compras', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_oferta')->constrained('mercado_ofertas')->cascadeOnDelete();
            $table->foreignId('id_usuario')->constrained('users')->cascadeOnDelete();
            $table->foreignId('id_carta_usuario')->nullable()->constrained('cartas_usuario')->nullOnDelete();
            $table->unsignedSmallInteger('precio');
            $table->timestamps();
            $table->unique(['id_oferta', 'id_usuario']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mercado_compras');
        Schema::dropIfExists('mercado_ofertas');
        Schema::dropIfExists('mercados');
        Schema::dropIfExists('configuracion_mercado_liga');
    }
};
