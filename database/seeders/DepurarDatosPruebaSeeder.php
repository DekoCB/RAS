<?php

namespace Database\Seeders;

use App\Models\Curso;
use App\Models\Docente;
use App\Models\Seccion;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Deja el sistema solo con los datos oficiales del colegio: borra todos los
 * alumnos, apoderados y docentes de prueba (con todo lo que cuelga de ellos)
 * y los cursos que no figuran en los horarios 2026.
 *
 * Conserva los docentes de los horarios oficiales, los cursos oficiales y los
 * horarios. Ejecutar despues de HorariosRasSeeder y antes de AlumnosRasSeeder.
 */
class DepurarDatosPruebaSeeder extends Seeder
{
    public function run(): void
    {
        $bloques = json_decode(file_get_contents(database_path('data/horarios_ras_2026.json')), true);
        $cursosOficiales = collect($bloques)->pluck('curso')->unique()->all();
        $personal = json_decode(file_get_contents(database_path('data/personal_ras_2026.json')), true);
        $emailsOficiales = collect($bloques)->pluck('docente')->filter()->unique()
            ->merge(collect($personal)->where('tipo', '!=', 'apoyo')->pluck('nombre'))
            ->map(fn ($n) => Str::slug($n, '.') . '@ras.edu.pe')->all();

        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        try {
            DB::transaction(function () use ($cursosOficiales, $emailsOficiales, $bloques) {
                $this->borrarAlumnosYApoderados();
                $this->borrarDocentesDePrueba($emailsOficiales);
                $this->borrarCursosNoOficiales($cursosOficiales, $bloques);
            });
        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }
    }

    private function borrarAlumnosYApoderados(): void
    {
        $estudiantes = DB::table('estudiantes')->pluck('id');
        $matriculas = DB::table('matriculas')->pluck('id');
        $apoderados = DB::table('apoderados')->pluck('id');
        $usuarios = DB::table('estudiantes')->whereNotNull('user_id')->pluck('user_id')
            ->merge(DB::table('apoderados')->whereNotNull('user_id')->pluck('user_id'));

        foreach ($this->tablasConColumna('matricula_id') as $tabla) {
            if ($tabla === 'postulantes') {
                DB::table($tabla)->whereIn('matricula_id', $matriculas)->update(['matricula_id' => null]);
            } else {
                DB::table($tabla)->whereIn('matricula_id', $matriculas)->delete();
            }
        }
        foreach ($this->tablasConColumna('estudiante_id') as $tabla) {
            if ($tabla !== 'matriculas') {
                DB::table($tabla)->whereIn('estudiante_id', $estudiantes)->delete();
            }
        }
        foreach ($this->tablasConColumna('apoderado_id') as $tabla) {
            DB::table($tabla)->whereIn('apoderado_id', $apoderados)->delete();
        }

        DB::table('matriculas')->delete();
        DB::table('estudiantes')->delete();
        DB::table('apoderados')->delete();
        $this->borrarUsuarios($usuarios->all());
    }

    private function borrarDocentesDePrueba(array $emailsOficiales): void
    {
        $oficiales = User::whereIn('email', $emailsOficiales)->pluck('id');

        // El personal de apoyo (sin usuario) forma parte de la lista oficial y se conserva.
        $docentes = Docente::where(fn ($q) => $q->whereNotIn('user_id', $oficiales)->orWhereNull('user_id'))
            ->where(fn ($q) => $q->whereNull('especialidad')->orWhere('especialidad', 'not like', 'Apoyo - %'))
            ->get();
        $usuarios = $docentes->pluck('user_id')->filter()
            ->merge(User::role('Docente')->whereNotIn('id', $oficiales)->pluck('id'))
            ->unique()->values()->all();

        // Tablas cuyo docente_id apunta a docentes.id
        foreach (['asistencias_docentes', 'comedor_registros', 'documentos', 'informes_descriptivos'] as $tabla) {
            DB::table($tabla)->whereIn('docente_id', $docentes->pluck('id'))->delete();
        }
        // Tablas cuyo docente_id apunta a users.id: el curso queda sin docente
        foreach (['horarios', 'seccion_curso', 'notas', 'nota_conceptos', 'nota_concepto_detalles', 'citaciones'] as $tabla) {
            DB::table($tabla)->whereIn('docente_id', $usuarios)->update(['docente_id' => null]);
        }

        DB::table('docentes')->whereIn('id', $docentes->pluck('id'))->delete();
        $this->borrarUsuarios($usuarios);
    }

    private function borrarCursosNoOficiales(array $cursosOficiales, array $bloques): void
    {
        $oficiales = Curso::whereIn('nombre', $cursosOficiales)->pluck('id');
        $noOficiales = Curso::whereNotIn('id', $oficiales)->pluck('id');

        // Secciones que no vienen en los cuadros: sin curso hasta que el colegio los entregue.
        $conHorario = collect($bloques)->map(fn ($b) => $b['grado'] . '|' . $b['seccion'])->unique();
        $sinHorario = Seccion::with('grado')->get()
            ->filter(fn ($s) => !$conHorario->contains($s->grado->nombre . '|' . $s->nombre))->pluck('id');
        DB::table('seccion_curso')->whereIn('seccion_id', $sinHorario)->delete();
        DB::table('horarios')->whereIn('seccion_id', $sinHorario)->delete();

        foreach (['seccion_curso', 'horarios', 'notas', 'incidencias'] as $tabla) {
            DB::table($tabla)->whereIn('curso_id', $noOficiales)->delete();
        }
        DB::table('cursos')->whereIn('id', $noOficiales)->delete();
    }

    private function borrarUsuarios(array $ids): void
    {
        if (!$ids) {
            return;
        }
        DB::table('model_has_roles')->where('model_type', User::class)->whereIn('model_id', $ids)->delete();
        DB::table('model_has_permissions')->where('model_type', User::class)->whereIn('model_id', $ids)->delete();
        DB::table('personal_access_tokens')->where('tokenable_type', User::class)->whereIn('tokenable_id', $ids)->delete();
        DB::table('users')->whereIn('id', $ids)->delete();
    }

    private function tablasConColumna(string $columna): array
    {
        return array_map(
            fn ($r) => $r->TABLE_NAME,
            DB::select('select TABLE_NAME from information_schema.columns where table_schema = database() and column_name = ?', [$columna])
        );
    }
}
