<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Estudiante extends Model
{
    /** Alumnos habilitados: los inhabilitados no salen en reportes de deudas, notas ni listas. */
    public function scopeHabilitados($query)
    {
        return $query->where(fn ($q) => $q->whereNull('estudiantes.estado')->orWhere('estudiantes.estado', '!=', 'inactivo'));
    }

    protected static function booted(): void
    {
        static::addGlobalScope(new \App\Models\Scopes\OrdenApellidosScope());
    }

    protected $guarded = [];

    /** @return BelongsTo<User, self> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function apoderados(): BelongsToMany
    {
        return $this->belongsToMany(Apoderado::class)
            ->withPivot(['relacion', 'principal'])
            ->withTimestamps();
    }

    public function matriculas(): HasMany
    {
        return $this->hasMany(Matricula::class);
    }

    public function asistencias(): HasMany
    {
        return $this->hasMany(Asistencia::class);
    }

    public function notas(): HasMany
    {
        return $this->hasMany(Nota::class);
    }

    public function incidencias(): HasMany
    {
        return $this->hasMany(Incidencia::class);
    }
}
