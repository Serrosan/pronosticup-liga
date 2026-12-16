<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Mercado extends Model
{
    protected $table = 'mercados';

    protected $fillable = ['id_liga', 'id_temporada', 'abierto_en'];

    protected function casts(): array
    {
        return ['abierto_en' => 'datetime'];
    }

    public function ofertas()
    {
        return $this->hasMany(MercadoOferta::class, 'id_mercado')->orderBy('posicion');
    }
}
