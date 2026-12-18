<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Grupo de WhatsApp del colegio; el enlace de invitacion se crea en WhatsApp y se guarda aqui para que cada quien entre a su grupo. */
class GrupoWhatsapp extends Model
{
    protected $table = 'grupos_whatsapp';

    protected $guarded = [];

    protected $casts = ['activo' => 'boolean'];

    public const TIPOS = [
        'alumnos' => 'Alumnos',
        'padres' => 'Padres de familia',
        'docentes' => 'Docentes',
        'coordinadores' => 'Coordinadores',
    ];

    public const NIVELES = ['Inicial', 'Primaria', 'Secundaria'];

    public function curso(): BelongsTo
    {
        return $this->belongsTo(Curso::class);
    }

    public function docente(): BelongsTo
    {
        return $this->belongsTo(User::class, 'docente_id');
    }

    public function miembros(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(User::class, 'grupo_whatsapp_miembros');
    }

    public function grado(): BelongsTo
    {
        return $this->belongsTo(Grado::class);
    }
}
