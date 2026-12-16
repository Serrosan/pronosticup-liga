<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MercadoCompra extends Model
{
    protected $table = 'mercado_compras';

    protected $fillable = ['id_oferta', 'id_usuario', 'id_carta_usuario', 'precio'];
}
