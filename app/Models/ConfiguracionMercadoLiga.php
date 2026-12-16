<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConfiguracionMercadoLiga extends Model
{
    protected $table = 'configuracion_mercado_liga';

    protected $fillable = [
        'id_liga', 'activo', 'precio_poco_comun', 'precio_rara', 'precio_legendaria',
        'prob_legendaria', 'max_compras', 'dias', 'hora', 'aviso_legendaria',
    ];

    protected function casts(): array
    {
        return ['activo' => 'boolean', 'aviso_legendaria' => 'boolean'];
    }
}
