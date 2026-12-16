<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MercadoOferta extends Model
{
    protected $table = 'mercado_ofertas';

    protected $fillable = ['id_mercado', 'posicion', 'id_tipo_carta', 'rareza', 'precio'];

    public function mercado()
    {
        return $this->belongsTo(Mercado::class, 'id_mercado');
    }

    public function tipoCarta()
    {
        return $this->belongsTo(TipoCarta::class, 'id_tipo_carta');
    }

    public function compras()
    {
        return $this->hasMany(MercadoCompra::class, 'id_oferta');
    }
}
