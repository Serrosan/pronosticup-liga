<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConfiguracionForjaLiga extends Model
{
    protected $table = 'configuracion_forja_liga';

    protected $fillable = [
        'id_liga', 'valor_comun', 'valor_poco_comun', 'valor_rara', 'valor_legendaria',
        'precio_tirada_poco_comun', 'precio_tirada_rara', 'precio_tirada_legendaria', 'aviso_legendaria',
    ];

    protected function casts(): array
    {
        return ['aviso_legendaria' => 'boolean'];
    }
}
