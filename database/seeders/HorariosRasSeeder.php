<?php

namespace Database\Seeders;

use App\Models\AnioEscolar;
use App\Models\Aula;
use App\Models\Curso;
use App\Models\Docente;
use App\Models\Grado;
use App\Models\Horario;
use App\Models\HorarioEscolar;
use App\Models\Seccion;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Carga los horarios 2026 entregados por el colegio (archivos Word de
 * Inicial, Primaria, Secundaria y los de cada profesor).
 *
 * Los datos estan en database/data/horarios_ras_2026.json: un bloque por
 * seccion, dia, hora de inicio/fin, curso y docente. Se puede volver a
 * ejecutar sin duplicar nada: reemplaza el horario de las secciones que
 * aparecen en el archivo y deja las demas como estan.
 *
 * Inicial y Primaria no traen docente por curso, salvo las areas con
 * especialista (Arte, Computacion, Educacion Fisica, Ingles de 3ro a 6to).
 * El resto de cursos queda a cargo de la tutora del grado.
 */
class HorariosRasSeeder extends Seeder
{
    /** DNI de la tutora de cada seccion de Inicial y Primaria (DocenteSeeder). */
    private const TUTORAS = [
        'Inicial 4 años|A' => '48418283',
        'Inicial 5 años|A' => '42244254',
        '1ro de Primaria|A' => '71319830',
        '2do de Primaria|A' => '74213467',
        '3ro de Primaria|A' => '72797612',
        '4to de Primaria|A' => '71202342',
        '5to de Primaria|A' => '73273849',
        '6to de Primaria|A' => '73270656',
    ];

    public function run(): void
    {
        $anio = AnioEscolar::where('activo', true)->first() ?? AnioEscolar::orderByDesc('fecha_inicio')->first();
        if (!$anio) {
            return;
        }
        $periodos = $anio->periodosAcademicos()->where('es_vacacional', false)->get();
        $bloques = json_decode(file_get_contents(database_path('data/horarios_ras_2026.json')), true);

        $this->ajustarHorariosEscolares();
        $this->asegurarSeccionB($anio);

        $docentes = $this->crearDocentes(collect($bloques)->pluck('docente')->filter()->unique());
        $tutoras = Docente::whereIn('dni', array_values(self::TUTORAS))->whereNotNull('user_id')->pluck('user_id', 'dni');
        $cursos = [];

        $porSeccion = collect($bloques)->groupBy(fn ($b) => $b['grado'] . '|' . $b['seccion']);
        foreach ($porSeccion as $clave => $items) {
            $seccion = Seccion::where('anio_escolar_id', $anio->id)
                ->where('nombre', $items[0]['seccion'])
                ->whereHas('grado', fn ($q) => $q->where('nombre', $items[0]['grado']))
                ->first();
            if (!$seccion) {
                $this->command?->warn("No existe la seccion {$clave}");
                continue;
            }
            $tutora = $tutoras[self::TUTORAS[$clave] ?? ''] ?? null;

            foreach ($periodos as $periodo) {
                Horario::where('seccion_id', $seccion->id)
                    ->where('periodo_academico_id', $periodo->id)->delete();

                $cursosSeccion = [];
                foreach ($items as $b) {
                    $cursos[$b['curso']] ??= Curso::firstOrCreate(['nombre' => $b['curso']])->id;
                    $docenteId = $b['docente'] ? ($docentes[$b['docente']] ?? null) : $tutora;
                    Horario::create([
                        'anio_escolar_id' => $anio->id,
                        'periodo_academico_id' => $periodo->id,
                        'seccion_id' => $seccion->id,
                        'curso_id' => $cursos[$b['curso']],
                        'docente_id' => $docenteId,
                        'dia_semana' => ucfirst($b['dia']),
                        'hora_inicio' => $b['ini'] . ':00',
                        'hora_fin' => $b['fin'] . ':00',
                    ]);
                    $cursosSeccion[$cursos[$b['curso']]][] = $docenteId;
                }

                // Cursos de la seccion: el docente del curso es el que mas horas tiene.
                $existentes = DB::table('seccion_curso')
                    ->where('seccion_id', $seccion->id)->where('periodo_academico_id', $periodo->id)
                    ->pluck('curso_id');
                foreach ($existentes as $cursoId) {
                    $conNotas = DB::table('notas')->where('seccion_id', $seccion->id)
                        ->where('periodo_academico_id', $periodo->id)->where('curso_id', $cursoId)->exists();
                    if (!isset($cursosSeccion[$cursoId]) && !$conNotas) {
                        DB::table('seccion_curso')->where('seccion_id', $seccion->id)
                            ->where('periodo_academico_id', $periodo->id)->where('curso_id', $cursoId)->delete();
                    }
                }
                foreach ($cursosSeccion as $cursoId => $ids) {
                    $conteo = array_count_values(array_filter($ids));
                    arsort($conteo);
                    $docenteId = $conteo ? array_key_first($conteo) : null;
                    DB::table('seccion_curso')->updateOrInsert(
                        ['seccion_id' => $seccion->id, 'periodo_academico_id' => $periodo->id, 'curso_id' => $cursoId],
                        ['anio_escolar_id' => $anio->id, 'docente_id' => $docenteId, 'updated_at' => now(), 'created_at' => now()]
                    );
                }
            }
        }
    }

    /** Horas de clase de cada nivel segun los cuadros del colegio. */
    private function ajustarHorariosEscolares(): void
    {
        $niveles = [
            // Inicial: clases de 45 min desde las 9:15, recreo 10:45-11:30
            'Inicial' => ['hora_inicio' => '09:15:00', 'duracion_clase_min' => 45, 'recreo_min' => 45, 'clases_por_dia' => 4, 'recreo_despues_de' => 2],
            // Primaria: bloques de 90 min desde las 8:00, recreo 9:30-9:45
            'Primaria' => ['hora_inicio' => '08:00:00', 'duracion_clase_min' => 90, 'recreo_min' => 15, 'clases_por_dia' => 3, 'recreo_despues_de' => 1],
            // Secundaria: clases de 45 min desde las 7:45, recreo 10:00-10:20
            'Secundaria' => ['hora_inicio' => '07:45:00', 'duracion_clase_min' => 45, 'recreo_min' => 20, 'clases_por_dia' => 8, 'recreo_despues_de' => 3],
        ];
        foreach ($niveles as $nivel => $datos) {
            HorarioEscolar::updateOrCreate(['nivel' => $nivel], $datos);
        }
    }

    /** El cuadro de secundaria trae 1ro A y 1ro B; el sistema solo tenia la A. */
    private function asegurarSeccionB(AnioEscolar $anio): void
    {
        $grado = Grado::where('nombre', '1ro de Secundaria')->first();
        if (!$grado || Seccion::where('anio_escolar_id', $anio->id)->where('grado_id', $grado->id)->where('nombre', 'B')->exists()) {
            return;
        }
        $aula = Aula::firstOrCreate(['nombre' => '1ro de Secundaria - B'], ['capacidad' => 30]);
        Seccion::create([
            'anio_escolar_id' => $anio->id,
            'grado_id' => $grado->id,
            'aula_id' => $aula->id,
            'nombre' => 'B',
            'turno' => 'Manana',
        ]);
    }

    /** Nombre completo => id de usuario. Crea la cuenta del docente si no existe. */
    private function crearDocentes($nombres): array
    {
        $ids = [];
        foreach ($nombres as $nombre) {
            $email = Str::slug($nombre, '.') . '@ras.edu.pe';
            $user = User::firstOrCreate(['email' => $email], [
                'name' => $nombre,
                'password' => Hash::make('Prueba2026'),
            ]);
            if (!$user->hasRole('Docente')) {
                $user->assignRole('Docente');
            }
            $partes = explode(' ', $nombre);
            // Sin DNI en los cuadros: entran con un usuario (nombre.apellido) hasta registrar su DNI.
            if (empty($user->dni)) {
                $user->update(['dni' => count($partes) > 1
                    ? Str::lower($partes[0]) . '.' . Str::lower($partes[count($partes) - 2])
                    : Str::lower($partes[0])]);
            }
            $apellidos = count($partes) > 2 ? implode(' ', array_slice($partes, -2)) : '';
            $docente = Docente::firstOrCreate(['user_id' => $user->id], [
                'nombres' => $apellidos ? implode(' ', array_slice($partes, 0, -2)) : $nombre,
                'apellidos' => $apellidos,
                'especialidad' => 'Secundaria',
                'estado' => 'activo',
            ]);
            if (empty($docente->codigo)) {
                $docente->update(['codigo' => 'DOC-' . str_pad((string) $docente->id, 5, '0', STR_PAD_LEFT)]);
            }
            $ids[$nombre] = $user->id;
        }
        return $ids;
    }
}
