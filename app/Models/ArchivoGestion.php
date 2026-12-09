<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ArchivoGestion extends Model
{
    protected $table = 'archivos_gestion';

    protected $guarded = [];

    public const CATEGORIAS = [
        'institucional' => 'Archivos institucionales',
        'ugel' => 'Archivos UGEL',
        'imprimir' => 'Archivos para imprimir',
        'siagie' => 'SIAGIE',
    ];

    public function subidoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'subido_por');
    }

    public function tamanoLegible(): string
    {
        $b = (int) $this->tamano;

        return $b >= 1048576 ? round($b / 1048576, 1) . ' MB' : max(1, round($b / 1024)) . ' KB';
    }
}
