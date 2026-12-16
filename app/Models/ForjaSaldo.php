<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ForjaSaldo extends Model
{
    protected $table = 'forja_saldos';

    protected $fillable = ['id_liga', 'id_usuario', 'id_temporada', 'puntos'];
}
