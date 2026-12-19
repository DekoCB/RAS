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
        'personal'    => 'Todo el personal',
    ];

    /** Roles que ven en su bandeja todos los comunicados, sea cual sea el destinatario. */
    public const VEN_TODO = ['SuperAdmin', 'Director', 'Secretaria', 'Auxiliar'];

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

    /** Comunicados que un miembro del personal puede abrir. */
    public function scopeParaPersonal(Builder $q, User $user): Builder
    {
        if ($user->hasAnyRole(self::VEN_TODO)) {
            return $q->where('activo', true);
        }
        $publicos = $user->hasRole('Docente') ? ['todos', 'docentes', 'personal'] : ['todos', 'personal'];
        $hoy = now()->toDateString();

        return $q->where('activo', true)->whereIn('destinatarios', $publicos)
            ->where(fn ($w) => $w->whereNull('publicar_desde')->orWhereDate('publicar_desde', '<=', $hoy))
            ->where(fn ($w) => $w->whereNull('publicar_hasta')->orWhereDate('publicar_hasta', '>=', $hoy));
    }

    /** Recientes (14 dias), dirigidos al usuario, ajenos y sin abrir: son los que se avisan. */
    public function scopeSinLeer(Builder $q, User $user): Builder
    {
        $publicos = $user->hasAnyRole(['Docente', 'Auxiliar', 'Director']) ? ['todos', 'docentes', 'personal'] : ['todos', 'personal'];
        $hoy = now()->toDateString();

        return $q->where('activo', true)->whereIn('destinatarios', $publicos)
            ->where('created_at', '>=', now()->subDays(14))
            ->where(fn ($w) => $w->whereNull('creado_por')->orWhere('creado_por', '!=', $user->id))
            ->where(fn ($w) => $w->whereNull('publicar_desde')->orWhereDate('publicar_desde', '<=', $hoy))
            ->whereNotIn('id', fn ($s) => $s->select('comunicado_id')->from('comunicado_lecturas')->where('user_id', $user->id));
    }

    public function marcarLeido(User $user): void
    {
        \Illuminate\Support\Facades\DB::table('comunicado_lecturas')->insertOrIgnore([
            'comunicado_id' => $this->id, 'user_id' => $user->id, 'leido_at' => now(),
        ]);
    }

    public function colorTipo(): string
    {
        return static::color($this->tipo);
    }

    public function etiquetaTipo(): string
    {
        return self::TIPOS[$this->tipo] ?? ucfirst($this->tipo);
    }

    /** "08:00 – 13:00", "desde las 08:00" o vacio si no tiene hora. */
    public function horario(): string
    {
        $inicio = substr((string) $this->hora_inicio, 0, 5);
        $fin = substr((string) $this->hora_fin, 0, 5);

        return match (true) {
            $inicio && $fin => "{$inicio} – {$fin}",
            (bool) $inicio => "desde las {$inicio}",
            (bool) $fin => "hasta las {$fin}",
            default => '',
        };
    }
}
