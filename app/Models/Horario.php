<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Horario extends Model
{
    protected $guarded = [];

    /**
     * Une las clases seguidas del mismo curso, seccion y docente (una clase de
     * 90 min ocupa dos bloques de 45) para mostrarlas como una sola. No guarda nada.
     */
    public static function fusionar(Collection $horarios): Collection
    {
        $res = new Collection();
        foreach ($horarios as $h) {
            $ant = $res->last();
            if ($ant
                && $ant->seccion_id === $h->seccion_id
                && $ant->periodo_academico_id === $h->periodo_academico_id
                && $ant->dia_semana === $h->dia_semana
                && $ant->curso_id === $h->curso_id
                && $ant->docente_id === $h->docente_id
                && $ant->hora_fin === $h->hora_inicio) {
                $ant->hora_fin = $h->hora_fin;
                continue;
            }
            $res->push(clone $h);
        }

        return $res;
    }

    public function anioEscolar(): BelongsTo
    {
        return $this->belongsTo(AnioEscolar::class);
    }

    public function seccion(): BelongsTo
    {
        return $this->belongsTo(Seccion::class);
    }

    public function periodoAcademico(): BelongsTo
    {
        return $this->belongsTo(PeriodoAcademico::class);
    }

    public function curso(): BelongsTo
    {
        return $this->belongsTo(Curso::class);
    }

    public function docente(): BelongsTo
    {
        return $this->belongsTo(User::class, 'docente_id');
    }
}
