<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class HorarioEscolar extends Model
{
    protected $table = 'horarios_escolares';

    protected $guarded = [];

    protected $casts = [
        'bloques' => 'array',
    ];

    /**
     * Bloques de la jornada del nivel: clases y recreos con su hora exacta.
     * Si el colegio definio los bloques (como en sus cuadros de horario) se usan
     * tal cual; si no, se calculan con la hora de inicio, duracion y recreo.
     *
     * @return array<int, array{tipo: string, inicio: string, fin: string}>
     */
    public function slots(): array
    {
        if (!empty($this->bloques)) {
            $n = 0;
            return array_map(function ($b) use (&$n) {
                $esRecreo = ($b['tipo'] ?? '') === 'Recreo';
                return [
                    'tipo' => $esRecreo ? 'Recreo' : 'Clase ' . (++$n),
                    'inicio' => $b['inicio'],
                    'fin' => $b['fin'],
                ];
            }, $this->bloques);
        }

        $slots = [];
        $cursor = Carbon::parse($this->hora_inicio);
        $duracion = (int) $this->duracion_clase_min;
        $recreo = (int) $this->recreo_min;
        $recreoDespues = (int) ($this->recreo_despues_de ?? 0);

        for ($i = 1; $i <= (int) $this->clases_por_dia; $i++) {
            $fin = $cursor->copy()->addMinutes($duracion);
            $slots[] = ['tipo' => 'Clase ' . $i, 'inicio' => $cursor->format('H:i'), 'fin' => $fin->format('H:i')];
            $cursor = $fin;

            if ($recreo > 0 && $recreoDespues === $i) {
                $finRecreo = $cursor->copy()->addMinutes($recreo);
                $slots[] = ['tipo' => 'Recreo', 'inicio' => $cursor->format('H:i'), 'fin' => $finRecreo->format('H:i')];
                $cursor = $finRecreo;
            }
        }

        return $slots;
    }
}
