<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ForjaMovimiento extends Model
{
    protected $table = 'forja_movimientos';

    protected $fillable = ['id_liga', 'id_usuario', 'id_temporada', 'tipo', 'puntos', 'id_carta_usuario', 'detalle'];
}
