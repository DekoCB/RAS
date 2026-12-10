<?php

namespace App\Console\Commands;

use App\Models\AnioEscolar;
use App\Models\Matricula;
use App\Models\Seccion;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Revisa las secciones del año activo que tienen alumnos matriculados pero ningun curso asignado
 * (sus alumnos verian "Mis cursos" vacio y no habria registro auxiliar).
 *
 *   php artisan secciones:revisar-cursos                      solo informa
 *   php artisan secciones:revisar-cursos --copiar             copia cursos y docentes desde otra seccion del mismo grado
 *   php artisan secciones:revisar-cursos --origen=3 --destino=2   copia de una seccion a otra, a eleccion
 */
class RevisarCursosSecciones extends Command
{
    protected $signature = 'secciones:revisar-cursos {--copiar : Copia desde la seccion hermana del mismo grado} {--origen= : ID de la seccion de la que se copia} {--destino= : ID de la seccion que recibe los cursos}';

    protected $description = 'Lista secciones con alumnos y sin cursos asignados; opcionalmente copia los cursos desde otra seccion.';

    public function handle(): int
    {
        $anio = AnioEscolar::where('activo', true)->first();
        if (! $anio) {
            $this->error('No hay año escolar activo.');

            return self::FAILURE;
        }

        if ($this->option('origen') && $this->option('destino')) {
            return $this->copiar((int) $this->option('origen'), (int) $this->option('destino'), $anio->id) ? self::SUCCESS : self::FAILURE;
        }

        $sinCursos = Seccion::with('grado')->where('anio_escolar_id', $anio->id)
            ->whereNotExists(fn ($q) => $q->select(DB::raw(1))->from('seccion_curso')->whereColumn('seccion_curso.seccion_id', 'secciones.id'))
            ->get();

        $filas = [];
        foreach ($sinCursos as $s) {
            $alumnos = Matricula::where('seccion_id', $s->id)->where('estado', Matricula::ESTADO_ACTIVA)->count();
            $hermana = Seccion::where('anio_escolar_id', $anio->id)->where('grado_id', $s->grado_id)->where('id', '!=', $s->id)
                ->whereExists(fn ($q) => $q->select(DB::raw(1))->from('seccion_curso')->whereColumn('seccion_curso.seccion_id', 'secciones.id'))->first();
            $filas[] = [$s->id, $s->grado->nombre . ' ' . $s->nombre, $alumnos, $hermana ? 'copiable desde ' . $hermana->grado->nombre . ' ' . $hermana->nombre . ' (id ' . $hermana->id . ')' : 'sin hermana: usa --origen y --destino', $hermana?->id];
        }

        $this->info("Año {$anio->nombre}: " . count($filas) . ' secciones sin cursos asignados.');
        $this->table(['ID', 'Sección', 'Alumnos', 'Opción'], array_map(fn ($f) => array_slice($f, 0, 4), $filas));

        $con = array_filter($filas, fn ($f) => $f[2] > 0);
        if ($con) {
            $this->warn(count($con) . ' de ellas tienen alumnos matriculados: esos alumnos no ven cursos.');
        }

        if ($this->option('copiar')) {
            foreach ($con as $f) {
                if ($f[4]) {
                    $this->copiar((int) $f[4], (int) $f[0], $anio->id);
                }
            }
        } elseif ($con) {
            $this->line('Para copiar desde la sección hermana: php artisan secciones:revisar-cursos --copiar');
        }

        return self::SUCCESS;
    }

    private function copiar(int $origen, int $destino, int $anioId): bool
    {
        if ($origen === $destino || ! Seccion::find($origen) || ! Seccion::find($destino)) {
            $this->error('Sección de origen o destino no válida.');

            return false;
        }
        $filas = DB::table('seccion_curso')->where('anio_escolar_id', $anioId)->where('seccion_id', $origen)->get();
        if ($filas->isEmpty()) {
            $this->error("La sección {$origen} no tiene cursos para copiar.");

            return false;
        }
        $n = 0;
        foreach ($filas as $f) {
            $n += DB::table('seccion_curso')->insertOrIgnore([
                'anio_escolar_id' => $f->anio_escolar_id, 'periodo_academico_id' => $f->periodo_academico_id, 'seccion_id' => $destino,
                'curso_id' => $f->curso_id, 'docente_id' => $f->docente_id, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        $this->info("Sección {$destino}: {$n} cursos copiados desde la sección {$origen} (con sus docentes).");

        return true;
    }
}
