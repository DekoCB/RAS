<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Anuncio extends Model
{
    protected $table = 'anuncios';

    protected $guarded = [];

    protected $casts = ['desde' => 'date', 'hasta' => 'date', 'activo' => 'boolean'];

    public const PUBLICOS = ['todos' => 'Todos', 'estudiantes' => 'Alumnos', 'personal' => 'Personal del colegio'];

    /** Anuncios programados para hoy segun quien mira. */
    public function scopeVigentes($q, string $publico)
    {
        $hoy = now('America/Lima')->toDateString();

        return $q->where('activo', true)->whereIn('publico', ['todos', $publico])
            ->where(fn ($w) => $w->whereNull('desde')->orWhereDate('desde', '<=', $hoy))
            ->where(fn ($w) => $w->whereNull('hasta')->orWhereDate('hasta', '>=', $hoy));
    }
}
