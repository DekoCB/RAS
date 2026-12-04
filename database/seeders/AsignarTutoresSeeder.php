<?php

namespace Database\Seeders;

use App\Models\Horario;
use App\Models\Seccion;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Pone a cada tutor (y a la profesora de Ingles) en los bloques de Inicial y Primaria
 * que todavia no tienen docente. No toca los bloques que ya tienen uno, asi que es
 * seguro en un sistema con horarios editados. Ver HorariosRasSeeder::tutoresEIngles().
 */
class AsignarTutoresSeeder extends Seeder
{
    public function run(): void
    {
        [$tutores, $ingles] = (new HorariosRasSeeder())->tutoresEIngles();

        foreach (Seccion::with('grado')->get() as $seccion) {
            $grado = $seccion->grado?->nombre;
            if (!$grado || ($seccion->nombre !== 'A' && !isset($tutores[$grado]))) {
                continue;
            }
            $tutor = $tutores[$grado] ?? null;
            if (!$tutor) {
                continue;
            }
            $sinDocente = Horario::where('seccion_id', $seccion->id)->whereNull('docente_id')->get();
            foreach ($sinDocente as $h) {
                $esIngles = $h->curso?->nombre === 'Ingles';
                $h->update(['docente_id' => ($esIngles ? ($ingles[$grado] ?? null) : null) ?? $tutor]);
            }

            // Docente del curso en la seccion: el que mas horas tiene en el horario.
            $pivotes = DB::table('seccion_curso')->where('seccion_id', $seccion->id)->whereNull('docente_id')->get();
            foreach ($pivotes as $p) {
                $ids = Horario::where('seccion_id', $seccion->id)->where('periodo_academico_id', $p->periodo_academico_id)
                    ->where('curso_id', $p->curso_id)->whereNotNull('docente_id')->pluck('docente_id')->countBy()->sortDesc();
                if ($ids->isNotEmpty()) {
                    DB::table('seccion_curso')->where('id', $p->id)->update(['docente_id' => $ids->keys()->first(), 'updated_at' => now()]);
                }
            }
        }
    }
}
