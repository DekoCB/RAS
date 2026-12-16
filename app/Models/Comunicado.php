<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Comunicado extends Model
{
    protected $guarded = [];

    protected $casts = [
        'fecha_evento'   => 'date',
        'fecha_fin'      => 'date',
        'publicar_desde' => 'date',
        'publicar_hasta' => 'date',
        'importante'     => 'boolean',
        'activo'         => 'boolean',
        'imagenes'       => 'array',
    ];

    public const TIPOS = [
        'comunicado' => 'Comunicado',
        'feriado'    => 'Feriado',
        'festividad' => 'Festividad',
        'actividad'  => 'Actividad escolar',
        'urgente'    => 'Aviso urgente',
    ];

    public const DESTINATARIOS = [
        'todos'       => 'Todos',
        'estudiantes' => 'Estudiantes',
        'docentes'    => 'Docentes',
    ];

    /** Color de la etiqueta por tipo (agenda y tarjetas). */
    public static function color(string $tipo): string
    {
        return match ($tipo) {
            'feriado'    => '#e83222',
            'festividad' => '#f59e0b',
            'actividad'  => '#1d2a7a',
            'urgente'    => '#b91c1c',
            default      => '#0f766e',
        };
    }

    public function creador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creado_por');
    }

    /** Comunicados vigentes hoy y dirigidos al publico indicado. */
    public function scopeVisiblesPara(Builder $q, string $publico): Builder
    {
        $hoy = now()->toDateString();

        return $q->where('activo', true)
            ->whereIn('destinatarios', ['todos', $publico])
            ->where(fn ($w) => $w->whereNull('publicar_desde')->orWhere('publicar_desde', '<=', $hoy))
            ->where(fn ($w) => $w->whereNull('publicar_hasta')->orWhere('publicar_hasta', '>=', $hoy));
    }

    /** URLs publicas de las imagenes adjuntas. */
    public function imagenesUrl(): array
    {
        return array_map(fn ($ruta) => url('storage/' . $ruta), $this->imagenes ?? []);
    }

    public function colorTipo(): string
    {
        return static::color($this->tipo);
    }

    public function etiquetaTipo(): string
    {
        return self::TIPOS[$this->tipo] ?? ucfirst($this->tipo);
    }
}
