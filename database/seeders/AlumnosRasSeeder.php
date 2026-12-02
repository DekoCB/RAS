<?php

namespace Database\Seeders;

use App\Models\AnioEscolar;
use App\Models\Estudiante;
use App\Models\Grado;
use App\Models\Matricula;
use App\Models\PeriodoAcademico;
use App\Models\Seccion;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Alumnos oficiales 2026 (archivo "alumnos 2026.xlsx" del colegio), en
 * database/data/alumnos_ras_2026.json. Crea el usuario, la ficha y la
 * matricula de cada uno en su grado y seccion.
 *
 * El archivo no trae DNI, asi que cada alumno recibe un codigo provisional
 * (RAS26 + numero) que sirve de usuario y clave hasta registrar su DNI.
 * Se puede repetir sin duplicar: reconoce a cada alumno por apellidos y nombres.
 */
class AlumnosRasSeeder extends Seeder
{
    public function run(): void
    {
        $anio = AnioEscolar::where('activo', true)->first() ?? AnioEscolar::orderByDesc('fecha_inicio')->first();
        $periodo = $anio ? (PeriodoAcademico::actualParaAnio($anio->id)
            ?? PeriodoAcademico::where('anio_escolar_id', $anio->id)->orderBy('orden')->first()) : null;
        if (!$anio || !$periodo) {
            $this->command?->warn('No hay anio escolar con periodos.');
            return;
        }

        // La lista de alumnos (datos de menores) no se sube a git: se copia aparte al servidor.
        $archivo = database_path('data/alumnos_ras_2026.json');
        if (!is_file($archivo)) {
            $this->command?->warn('Falta database/data/alumnos_ras_2026.json; no se cargan alumnos.');
            return;
        }
        $alumnos = json_decode(file_get_contents($archivo), true);
        $ordinales = [1 => '1ro', 2 => '2do', 3 => '3ro', 4 => '4to', 5 => '5to', 6 => '6to'];
        $siguiente = (int) DB::table('estudiantes')->where('codigo', 'like', 'RAS26%')
            ->selectRaw('max(cast(substr(codigo, 6) as unsigned)) m')->value('m');

        foreach ($alumnos as $a) {
            $nombreGrado = $a['nivel'] === 'Inicial'
                ? 'Inicial ' . $a['grado'] . ' años'
                : $ordinales[$a['grado']] . ' de ' . $a['nivel'];
            $grado = Grado::where('nombre', $nombreGrado)->first();
            $seccion = $grado ? Seccion::where('anio_escolar_id', $anio->id)
                ->where('grado_id', $grado->id)->where('nombre', $a['seccion'])->first() : null;
            if (!$seccion) {
                $this->command?->warn("Sin seccion para {$a['apellidos']} {$a['nombres']} ({$nombreGrado} {$a['seccion']})");
                continue;
            }

            $estudiante = Estudiante::where('apellidos', $a['apellidos'])->where('nombres', $a['nombres'])->first();
            if (!$estudiante) {
                $codigo = 'RAS26' . str_pad((string) ++$siguiente, 4, '0', STR_PAD_LEFT);
                $user = User::create([
                    'name' => $a['apellidos'] . ' ' . $a['nombres'],
                    'email' => strtolower($codigo) . '@ras.edu.pe',
                    'dni' => $codigo,
                    'password' => Hash::make($codigo),
                ]);
                $user->assignRole('Estudiante');
                $estudiante = Estudiante::create([
                    'user_id' => $user->id,
                    'codigo' => $codigo,
                    'dni' => $codigo,
                    'nombres' => $a['nombres'],
                    'apellidos' => $a['apellidos'],
                    'estado' => 'activo',
                ]);
            }

            Matricula::updateOrCreate(
                ['anio_escolar_id' => $anio->id, 'periodo_academico_id' => $periodo->id, 'estudiante_id' => $estudiante->id],
                [
                    'grado_id' => $grado->id,
                    'seccion_id' => $seccion->id,
                    'fecha_matricula' => now()->toDateString(),
                    'estado' => Matricula::ESTADO_ACTIVA,
                    'repitente' => false,
                ]
            );
        }
    }
}
