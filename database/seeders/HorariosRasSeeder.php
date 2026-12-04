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
 * El resto de cursos queda sin docente asignado hasta que el colegio lo indique.
 */
class HorariosRasSeeder extends Seeder
{
    /** Bloques de clase y recreo de cada nivel, tal como figuran en los cuadros del colegio. */
    private const BLOQUES = [
        'Inicial' => [
            ['Clase', '09:15', '10:00'], ['Clase', '10:00', '10:45'], ['Recreo', '10:45', '11:30'],
            ['Clase', '11:30', '12:15'], ['Clase', '12:15', '12:55'],
        ],
        'Primaria' => [
            ['Clase', '08:00', '08:45'], ['Clase', '08:45', '09:30'], ['Recreo', '09:30', '09:45'],
            ['Clase', '09:45', '10:30'], ['Clase', '10:30', '11:15'], ['Recreo', '11:15', '11:45'],
            ['Clase', '11:45', '12:35'], ['Clase', '12:35', '13:25'],
        ],
        'Secundaria' => [
            ['Clase', '07:45', '08:30'], ['Clase', '08:30', '09:15'], ['Clase', '09:15', '10:00'],
            ['Recreo', '10:00', '10:20'], ['Clase', '10:20', '11:10'], ['Clase', '11:10', '12:00'],
            ['Recreo', '12:00', '12:25'], ['Clase', '12:25', '13:10'], ['Clase', '13:10', '13:55'],
        ],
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
        [$tutores, $ingles] = $this->tutoresEIngles();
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

            foreach ($periodos as $periodo) {
                Horario::where('seccion_id', $seccion->id)
                    ->where('periodo_academico_id', $periodo->id)->delete();

                $cursosSeccion = [];
                foreach ($items as $b) {
                    $cursos[$b['curso']] ??= Curso::firstOrCreate(['nombre' => $b['curso']])->id;
                    $docenteId = $b['docente'] ? ($docentes[$b['docente']] ?? null) : null;
                    // Inicial y Primaria: la tutora del grado dicta lo que no tiene docente nombrado;
                    // el Ingles de Inicial, 1ro y 2do lo dicta la profesora de Ingles de la lista docente.
                    if ($docenteId === null && $b['curso'] === 'Ingles') {
                        $docenteId = $ingles[$b['grado']] ?? null;
                    }
                    $docenteId ??= $tutores[$b['grado']] ?? null;
                    // Un bloque de 90 min ocupa dos bloques de 45: una fila por bloque, como la grilla del colegio.
                    foreach ($this->partirEnBloques($b['nivel'], $b['ini'], $b['fin']) as [$ini, $fin]) {
                        Horario::create([
                            'anio_escolar_id' => $anio->id,
                            'periodo_academico_id' => $periodo->id,
                            'seccion_id' => $seccion->id,
                            'curso_id' => $cursos[$b['curso']],
                            'docente_id' => $docenteId,
                            'dia_semana' => ucfirst($b['dia']),
                            'hora_inicio' => $ini . ':00',
                            'hora_fin' => $fin . ':00',
                        ]);
                    }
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

    /** Jornada de cada nivel segun los cuadros del colegio (hora de ingreso y bloques de clase). */
    private function ajustarHorariosEscolares(): void
    {
        $niveles = [
            'Inicial' => ['hora_inicio' => '08:30:00', 'duracion_clase_min' => 45, 'recreo_min' => 45, 'clases_por_dia' => 4, 'recreo_despues_de' => 2],
            'Primaria' => ['hora_inicio' => '07:45:00', 'duracion_clase_min' => 45, 'recreo_min' => 15, 'clases_por_dia' => 6, 'recreo_despues_de' => 2],
            'Secundaria' => ['hora_inicio' => '07:30:00', 'duracion_clase_min' => 45, 'recreo_min' => 20, 'clases_por_dia' => 7, 'recreo_despues_de' => 3],
        ];
        foreach ($niveles as $nivel => $datos) {
            $bloques = array_map(fn ($b) => ['tipo' => $b[0], 'inicio' => $b[1], 'fin' => $b[2]], self::BLOQUES[$nivel]);
            HorarioEscolar::updateOrCreate(['nivel' => $nivel], $datos + ['bloques' => $bloques]);
        }
    }

    /**
     * Tutor de cada grado y profesora de Ingles, segun la lista docente 2026
     * (database/data/personal_ras_2026.json). 5to de Primaria lo tutela Richard Quispe Huancco,
     * que ya viene de los cuadros de horario.
     *
     * @return array{0: array<string, int>, 1: array<string, int>}
     */
    public function tutoresEIngles(): array
    {
        $archivo = database_path('data/personal_ras_2026.json');
        $lista = is_file($archivo) ? json_decode(file_get_contents($archivo), true) : [];
        $idDe = fn (string $nombre) => User::where('email', Str::slug($nombre, '.') . '@ras.edu.pe')->value('id');

        $tutores = [];
        $ingles = [];
        foreach ($lista as $p) {
            if (!empty($p['tutor_de']) && ($id = $idDe($p['nombre']))) {
                $tutores[$p['tutor_de']] = $id;
            }
            foreach ($p['ingles_en'] ?? [] as $grado) {
                if ($id = $idDe($p['nombre'])) {
                    $ingles[$grado] = $id;
                }
            }
        }
        if ($id = $idDe('Richard Quispe Huancco')) {
            $tutores['5to de Primaria'] = $id;
        }

        return [$tutores, $ingles];
    }

    /** Divide un tramo en los bloques de clase del nivel; si no encaja, queda como una sola fila. */
    private function partirEnBloques(string $nivel, string $ini, string $fin): array
    {
        $partes = [];
        foreach (self::BLOQUES[$nivel] as [$tipo, $i, $f]) {
            if ($tipo === 'Clase' && $i >= $ini && $f <= $fin) {
                $partes[] = [$i, $f];
            }
        }

        return $partes && $partes[0][0] === $ini && end($partes)[1] === $fin ? $partes : [[$ini, $fin]];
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
