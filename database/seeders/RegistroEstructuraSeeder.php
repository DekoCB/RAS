<?php

namespace Database\Seeders;

use App\Models\Competencia;
use App\Models\Curso;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Competencias y capacidades de Primaria tomadas del registro auxiliar del colegio.
 * El Excel junta varios cursos del sistema en una sola hoja (Matematica = Aritmetica, Geometria, Algebra y Razonamiento
 * Matematico); aqui cada competencia se reparte al curso que dicta la etiqueta entre parentesis. Solo crea las de cursos que aun no tienen.
 */
class RegistroEstructuraSeeder extends Seeder
{
    /** pista (sin tildes, minusculas) => nombre del curso en el sistema */
    private const CURSOS = [
        'aritmetica' => 'Aritmetica', 'geometria' => 'Geometria', 'algebra' => 'Algebra', 'raz. matem' => 'Razonamiento Matematico',
        'literatura' => 'Literatura', 'lenguaje' => 'Lenguaje y Caligrafia', 'raz. verbal' => 'Razonamiento Verbal',
        'historia' => 'Historia y Geografia', 'geografia' => 'Historia y Geografia',
        'quimica' => 'Quimica', 'biologia' => 'Biologia', 'fisica' => 'Fisica',
    ];

    public function run(): void
    {
        $datos = json_decode(file_get_contents(database_path('data/registro_estructura_primaria.json')), true);
        $porCurso = [];

        foreach ($datos as $area => $competencias) {
            foreach ($competencias as $comp) {
                $clave = Str::lower(Str::ascii($comp['nombre']));
                $curso = $area === 'Religion' ? 'Religion' : null;
                foreach (self::CURSOS as $pista => $nombre) {
                    if (Str::contains($clave, $pista)) {
                        $curso = $nombre;
                        break;
                    }
                }
                if ($curso) {
                    $porCurso[$curso][] = $comp;
                }
            }
        }

        foreach ($porCurso as $nombre => $competencias) {
            $curso = Curso::where('nombre', $nombre)->first();
            if (! $curso || Competencia::where('curso_id', $curso->id)->where('nivel', 'Primaria')->exists()) {
                continue;
            }
            foreach ($competencias as $i => $comp) {
                $k = Competencia::create(['curso_id' => $curso->id, 'nivel' => 'Primaria', 'orden' => $i + 1, 'nombre' => $comp['nombre']]);
                foreach ($comp['capacidades'] as $j => $cap) {
                    $k->capacidades()->create(['orden' => $j + 1, 'nombre' => $cap]);
                }
            }
        }
    }
}
