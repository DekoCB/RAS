<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GaleriaCarpeta extends Model
{
    protected $table = 'galeria_carpetas';

    protected $guarded = [];

    public function fotos()
    {
        return $this->hasMany(GaleriaFoto::class, 'carpeta_id');
    }

    public function creador()
    {
        return $this->belongsTo(User::class, 'creado_por');
    }
}
