<?php

namespace Database\Seeders;

use App\Models\AnioEscolar;
use App\Models\Capacidad;
use App\Models\Competencia;
use App\Models\Estudiante;
use App\Models\Matricula;
use App\Models\RegistroNota;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Notas de ejemplo en el registro auxiliar para los alumnos de prueba de Inicial y Secundaria (I bimestre, marzo y abril).
 * Si el alumno de prueba no existe en la base, no hace nada.
 */
class RegistroPruebaSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RegistroEstructuraNivelesSeeder::class);

        $anio = AnioEscolar::where('activo', 1)->first();
        if (! $anio) {
            return;
        }

        foreach (['PRUEBA LOPEZ NINA INICIAL', 'PRUEBA LOPEZ JOVEN SECUNDARIA'] as $nombre) {
            $est = Estudiante::whereRaw("CONCAT(apellidos,' ',nombres) = ?", [$nombre])->first();
            $mat = $est ? Matricula::where('estudiante_id', $est->id)->where('anio_escolar_id', $anio->id)->where('estado', 'activa')->first() : null;
            if (! $mat) {
                continue;
            }
            $cursos = DB::table('seccion_curso')->where('anio_escolar_id', $anio->id)->where('seccion_id', $mat->seccion_id)->pluck('curso_id')->unique();
            $n = 0;
            foreach ($cursos as $cursoId) {
                $capacidades = Capacidad::whereIn('competencia_id', Competencia::where('curso_id', $cursoId)->pluck('id'))->pluck('id');
                foreach ($capacidades as $capId) {
                    // Una nota por capacidad: marzo o abril segun la capacidad, para probar el filtro por mes. Valor entre 10 y 20, repetible.
                    $mes = $capId % 2 ? 3 : 4;
                    $valor = 10 + (crc32($est->id . '-' . $cursoId . '-' . $capId) % 11);
                    RegistroNota::updateOrCreate(
                        ['anio_escolar_id' => $anio->id, 'bimestre' => 1, 'seccion_id' => $mat->seccion_id, 'curso_id' => $cursoId, 'estudiante_id' => $est->id, 'capacidad_id' => $capId],
                        ['mes' => $mes, 'valor' => $valor]
                    );
                    $n++;
                }
            }
            $this->command?->info("$nombre: $n notas");
        }
    }
}
