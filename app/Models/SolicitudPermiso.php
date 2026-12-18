<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SolicitudPermiso extends Model
{
    protected $table = 'solicitudes_permiso';

    protected $guarded = [];

    protected $casts = ['desde' => 'date', 'hasta' => 'date', 'resuelto_at' => 'datetime'];

    public const ESTADOS = ['pendiente' => 'Pendiente', 'aprobado' => 'Aprobado', 'rechazado' => 'Rechazado'];

    public function solicitante()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function resueltoPor()
    {
        return $this->belongsTo(User::class, 'resuelto_por');
    }
}
