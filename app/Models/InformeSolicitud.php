<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InformeSolicitud extends Model
{
    protected $table = 'informe_solicitudes';

    protected $guarded = [];

    protected $casts = ['fecha_limite' => 'date'];

    public function informes()
    {
        return $this->hasMany(Informe::class, 'solicitud_id');
    }
}
