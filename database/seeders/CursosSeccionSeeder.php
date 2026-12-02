<?php

namespace Database\Seeders;

use App\Models\AnioEscolar;
use App\Models\Curso;
use App\Models\Seccion;
use Illuminate\Database\Seeder;

/**
 * Asigna a cada seccion los cursos base de su nivel para los periodos
 * regulares del anio activo, de modo que Horarios, Notas y Cierre de notas
 * tengan cursos con los que trabajar. Se pueden ajustar luego desde
 * Horarios (paso 2, "Anadir curso").
 */
class CursosSeccionSeeder extends Seeder
{
    private const INICIAL = ['Comunicacion', 'Matematica', 'Ciencia y Ambiente', 'Personal Social', 'Psicomotricidad', 'Arte', 'Religion'];
    private const REGULAR = ['Comunicacion', 'Matematica I', 'Matematica II', 'Personal Social', 'Ciencia y Tecnologia', 'Ingles', 'Educacion Fisica', 'Religion', 'Computacion', 'Psicologia'];

    public function run(): void
    {
        $anio = AnioEscolar::where('activo', true)->first() ?? AnioEscolar::orderByDesc('fecha_inicio')->first();
        if (!$anio) {
            return;
        }

        $periodos = $anio->periodosAcademicos()->where('es_vacacional', false)->get();
        $cursos = Curso::all()->keyBy('nombre');

        foreach (Seccion::with('grado')->where('anio_escolar_id', $anio->id)->get() as $seccion) {
            $nombres = $seccion->grado?->nivel === 'Inicial' ? self::INICIAL : self::REGULAR;
            foreach ($periodos as $periodo) {
                foreach ($nombres as $nombre) {
                    $curso = $cursos->get($nombre);
                    if (!$curso) {
                        continue;
                    }
                    $existe = $seccion->cursos()
                        ->wherePivot('anio_escolar_id', $anio->id)
                        ->wherePivot('periodo_academico_id', $periodo->id)
                        ->where('cursos.id', $curso->id)->exists();
                    if (!$existe) {
                        $seccion->cursos()->attach($curso->id, [
                            'anio_escolar_id' => $anio->id,
                            'periodo_academico_id' => $periodo->id,
                            'docente_id' => null,
                        ]);
                    }
                }
            }
        }
    }
}
