<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Entrada de Actualizaciones: la Forja y el Mercado (sale como NUEVO a los jugadores). */
return new class extends Migration
{
    private const SLUG = 'forja-y-mercado';

    public function up(): void
    {
        if (DB::table('actualizaciones')->where('slug', self::SLUG)->exists()) {
            return;
        }

        DB::table('actualizaciones')->insert([
            'slug' => self::SLUG,
            'tipo' => 'hecho',
            'fecha' => '2026-12-16',
            'emoji' => '🔨',
            'titulo' => 'La Forja y el Mercado',
            'intro' => 'Las cartas que no te sirven ya no se tiran: se funden y dan puntos. Y con esos puntos puedes ir a por las cartas que te faltan.',
            'entra_en_vigor' => null,
            'puntos' => json_encode([
                'Descartar desaparece: ahora en tu mano cada carta tiene el botón 🔥 Fundir. Fundirla da puntos de Forja: Común 1, Poco común 2, Rara 4, Legendaria 8.',
                'Nueva pestaña 🔨 Forja en Mis Cartas: con tus puntos compras una tirada con rareza asegurada (Poco común o mejor 4 puntos, Rara o mejor 6, Legendaria asegurada 10). Llega como sobre.',
                'Nueva pestaña 🛒 Mercado: 3 cartas con precio (Poco común 5, Rara 8, y la tercera Rara o, a veces, Legendaria por 13). Son las mismas para todos, pero cada uno compra en su propio mercado: nadie te la quita.',
                'El Mercado se renueva los lunes y los jueves a las 10:00, con aviso. Puedes comprar como mucho 2 cartas de cada mercado, y llegan ya abiertas a tu mano.',
                'Si alguien saca una Legendaria en la Forja o la compra en el Mercado, sale en las novedades de la liga (sin decir cuál).',
            ], JSON_UNESCAPED_UNICODE),
            'notas' => json_encode([
                'Comprar siempre cuesta más de lo que da fundir: no se puede fundir y comprar en bucle.',
                'Ni fundir ni comprar se puede deshacer. Para comprar necesitas sitio en la mano: juega o funde antes.',
                'Los puntos de Forja son de esta temporada: con la temporada nueva, la barra empieza de cero.',
            ], JSON_UNESCAPED_UNICODE),
            'publicada' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('actualizaciones')->where('slug', self::SLUG)->delete();
    }
};
