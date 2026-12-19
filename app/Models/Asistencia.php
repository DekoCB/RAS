<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Asistencia extends Model
{
    protected $guarded = [];

    protected $casts = [
        'justificada'                 => 'boolean',
        'justificacion_solicitada_at' => 'datetime',
        'justificacion_resuelta_at'   => 'datetime',
    ];

    /**
     * Estado legible considerando la justificacion: Presente, Tardanza,
     * Tardanza justificada, Inasistencia justificada o Inasistencia
     * injustificada. El estado legado 'justificado' cuenta como
     * inasistencia justificada.
     */
    public function estadoNormalizado(): string
    {
        return match (strtolower((string) $this->estado)) {
            'tardanza' => 'tarde',
            'falta'    => 'ausente',
            default    => strtolower((string) $this->estado),
        };
    }

    public function etiquetaDetallada(): string
    {
        $estado = $this->estadoNormalizado();
        $just = $this->justificada || $estado === 'justificado';

        return match (true) {
            $this->esPermiso()           => 'Permiso',
            $estado === 'presente'       => 'Presente',
            $estado === 'tarde' && $just => 'Tardanza justificada',
            $estado === 'tarde'          => 'Tardanza',
            $just                        => 'Inasistencia justificada',
            default                      => 'Inasistencia injustificada',
        };
    }

    /** Falta con permiso: cuenta como justificada. */
    public function esPermiso(): bool
    {
        return (bool) $this->justificada && $this->justificacion_motivo === 'Permiso';
    }

    /** Se puede pedir justificacion para faltas y tardanzas aun no justificadas. */
    public function puedeJustificar(): bool
    {
        $estado = $this->estadoNormalizado();

        return in_array($estado, ['ausente', 'tarde'], true)
            && !$this->justificada
            && $this->justificacion_estado !== 'pendiente';
    }

    public function anioEscolar(): BelongsTo
    {
        return $this->belongsTo(AnioEscolar::class);
    }

    public function seccion(): BelongsTo
    {
        return $this->belongsTo(Seccion::class);
    }

    public function estudiante(): BelongsTo
    {
        return $this->belongsTo(Estudiante::class);
    }

    public function registradoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registrado_por');
    }
}
