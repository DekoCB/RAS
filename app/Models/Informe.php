<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Informe extends Model
{
    protected $table = 'informes';

    protected $guarded = [];

    public const ESTADOS = ['enviado' => 'Enviado', 'recibido' => 'Recibido', 'observado' => 'Observado'];

    public function autor()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function solicitud()
    {
        return $this->belongsTo(InformeSolicitud::class, 'solicitud_id');
    }
}
