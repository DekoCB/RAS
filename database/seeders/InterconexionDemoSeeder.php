<?php

namespace Database\Seeders;

use App\Models\AnioEscolar;
use App\Models\Apoderado;
use App\Models\Deuda;
use App\Models\Docente;
use App\Models\Estudiante;
use App\Models\Grado;
use App\Models\Matricula;
use App\Models\PeriodoAcademico;
use App\Models\Seccion;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Datos de prueba para ver como se conectan los roles: un usuario por cada rol
 * que aun no tenia uno (clave Prueba2026) y una familia de alumnos de prueba
 * con notas, asistencias, pagos, incidencias, citaciones, psicologia, pastoral,
 * biblioteca, comedor y mas.
 *
 * Los alumnos de prueba llevan el apellido PRUEBA y sus usuarios terminan en
 * @ras.test, asi se distinguen (y se pueden borrar) sin tocar a los oficiales.
 * Se ejecuta una sola vez: si ya existe estudiante@ras.test no hace nada.
 */
class InterconexionDemoSeeder extends Seeder
{
    private const CLAVE = 'Prueba2026';

    public function run(): void
    {
        if (User::where('email', 'estudiante@ras.test')->exists()) {
            $this->command?->info('Los datos de prueba ya existen.');
            return;
        }

        $anio = AnioEscolar::where('activo', true)->first() ?? AnioEscolar::orderByDesc('fecha_inicio')->first();
        $periodo = PeriodoAcademico::actualParaAnio($anio->id);
        $director = User::role('Director')->first();
        $dirId = $director?->id;

        DB::transaction(function () use ($anio, $periodo, $dirId) {
            $roles = $this->usuariosPorRol();
            [$estudiantes, $apoderados] = $this->familias($anio, $periodo, $roles);
            $this->notasYAsistencias($anio, $periodo, $estudiantes, $dirId);
            $this->pagos($anio, $estudiantes, $roles, $dirId);
            $this->convivencia($anio, $estudiantes, $roles, $dirId);
            $this->servicios($estudiantes, $apoderados, $roles, $dirId);
            $this->gestion($anio, $roles, $dirId);
        });
    }

    /** Un usuario por rol, solo si el rol no tenia ninguno. @return array<string, User> */
    private function usuariosPorRol(): array
    {
        $porRol = [
            'Academia' => 'Coordinacion Academia', 'Administracion' => 'Administrador Prueba',
            'Auxiliar' => 'Auxiliar Prueba', 'Bibliotecario' => 'Bibliotecario Prueba',
            'Comedor' => 'Encargado Comedor', 'Contador' => 'Contador Prueba',
            'CoordinadorAcademico' => 'Coordinador Academico', 'CoordinadorGeneral' => 'Coordinador General',
            'CoordinadorNivel' => 'Coordinador de Nivel', 'EspecialistaUGEL' => 'Especialista UGEL',
            'Pastoral' => 'Responsable Pastoral', 'Promotora' => 'Promotora Prueba', 'Psicologia' => 'Psicologa Prueba',
        ];
        $res = [];
        foreach ($porRol as $rol => $nombre) {
            $existente = User::role($rol)->first();
            if ($existente) {
                $res[$rol] = $existente;
                continue;
            }
            $usuario = strtolower($rol);
            $user = User::create([
                'name' => $nombre,
                'email' => $usuario . '@ras.test',
                'dni' => $usuario,
                'password' => Hash::make(self::CLAVE),
            ]);
            $user->assignRole($rol);
            if ($rol === 'Auxiliar') {
                Docente::create([
                    'user_id' => $user->id, 'nombres' => 'Auxiliar', 'apellidos' => 'Prueba',
                    'especialidad' => 'Auxiliar', 'estado' => 'activo', 'codigo' => 'AUX-00001',
                ]);
            }
            $res[$rol] = $user;
        }
        foreach (['Director', 'Secretaria', 'Docente'] as $rol) {
            $res[$rol] = User::role($rol)->orderBy('id')->first();
        }

        return $res;
    }

    /** @return array{0: array<string, Estudiante>, 1: array<string, Apoderado>} */
    private function familias(AnioEscolar $anio, PeriodoAcademico $periodo, array $roles): array
    {
        $seccion = fn (string $grado, string $sec) => Seccion::where('anio_escolar_id', $anio->id)->where('nombre', $sec)
            ->whereHas('grado', fn ($q) => $q->where('nombre', $grado))->firstOrFail();

        $alumnos = [
            'estudiante' => ['PRUEBA GARCIA', 'ESTUDIANTE', '3ro de Secundaria', 'A', 'estudiante@ras.test', 'estudiante'],
            'hermano' => ['PRUEBA GARCIA', 'HERMANO MENOR', '4to de Primaria', 'A', 'hermano@ras.test', 'hermano'],
            'inicial' => ['PRUEBA LOPEZ', 'NINA INICIAL', 'Inicial 5 años', 'A', 'inicial@ras.test', 'inicial'],
            'sec1b' => ['PRUEBA LOPEZ', 'JOVEN SECUNDARIA', '1ro de Secundaria', 'B', 'secundaria@ras.test', 'secundaria'],
        ];
        $estudiantes = [];
        foreach ($alumnos as $k => [$ap, $no, $gradoNombre, $sec, $email, $login]) {
            $user = User::create(['name' => "$ap $no", 'email' => $email, 'dni' => $login, 'password' => Hash::make(self::CLAVE)]);
            $user->assignRole('Estudiante');
            $estudiante = Estudiante::create([
                'user_id' => $user->id, 'codigo' => strtoupper($login), 'dni' => strtoupper($login),
                'nombres' => $no, 'apellidos' => $ap, 'estado' => 'activo', 'sexo' => $k === 'inicial' ? 'F' : 'M',
                'fecha_nacimiento' => now()->subYears($k === 'inicial' ? 5 : ($k === 'hermano' ? 9 : 14))->toDateString(),
                'ciudad' => 'Juliaca', 'direccion' => 'Jr. Los Pinos 123',
            ]);
            $s = $seccion($gradoNombre, $sec);
            Matricula::create([
                'anio_escolar_id' => $anio->id, 'periodo_academico_id' => $periodo->id, 'estudiante_id' => $estudiante->id,
                'grado_id' => $s->grado_id, 'seccion_id' => $s->id, 'fecha_matricula' => now()->toDateString(),
                'estado' => Matricula::ESTADO_ACTIVA, 'repitente' => false, 'registrado_por_id' => $roles['Secretaria']?->id,
            ]);
            $estudiantes[$k] = $estudiante;
        }

        $padreUser = User::create(['name' => 'Padre Prueba Garcia', 'email' => 'padre@ras.test', 'dni' => 'padre', 'password' => Hash::make(self::CLAVE)]);
        $padreUser->assignRole('PadreFamilia');
        $a1 = Apoderado::create([
            'user_id' => $padreUser->id, 'nombres' => 'PADRE', 'apellidos' => 'PRUEBA GARCIA', 'dni' => '90000101', 'sexo' => 'M',
            'estado_civil' => 'Casado(a)', 'ciudad' => 'Juliaca', 'telefono' => '999111222', 'email' => 'padre@ras.test', 'direccion' => 'Jr. Los Pinos 123',
        ]);
        $a2 = Apoderado::create([
            'nombres' => 'MADRE', 'apellidos' => 'PRUEBA LOPEZ', 'dni' => '90000102', 'sexo' => 'F',
            'estado_civil' => 'Soltero(a)', 'ciudad' => 'Juliaca', 'telefono' => '999333444', 'direccion' => 'Av. Bolognesi 45',
        ]);
        $a1->estudiantes()->attach([
            $estudiantes['estudiante']->id => ['relacion' => 'Padre', 'principal' => true],
            $estudiantes['hermano']->id => ['relacion' => 'Padre', 'principal' => true],
        ]);
        $a2->estudiantes()->attach([
            $estudiantes['inicial']->id => ['relacion' => 'Madre', 'principal' => true],
            $estudiantes['sec1b']->id => ['relacion' => 'Madre', 'principal' => true],
        ]);

        return [$estudiantes, ['padre' => $a1, 'madre' => $a2]];
    }

    private function notasYAsistencias(AnioEscolar $anio, PeriodoAcademico $periodo, array $estudiantes, ?int $dirId): void
    {
        $evaluaciones = AnioEscolar::evaluacionesPara($anio->tipo_periodo);
        $perfiles = ['estudiante' => [15, 5], 'hermano' => [17, 3], 'inicial' => [16, 2], 'sec1b' => [11, 7]];
        mt_srand(2026);
        foreach ($estudiantes as $k => $est) {
            $mat = $est->matriculas()->first();
            $cursos = DB::table('seccion_curso')->where('seccion_id', $mat->seccion_id)
                ->where('periodo_academico_id', $periodo->id)->get();
            [$base, $var] = $perfiles[$k];
            foreach ($cursos as $c) {
                foreach (array_slice($evaluaciones, 0, 3) as $i => $ev) {
                    $valor = max(5, min(20, $base + mt_rand(-$var, $var)));
                    DB::table('notas')->insert([
                        'anio_escolar_id' => $anio->id, 'periodo_academico_id' => $periodo->id, 'curso_id' => $c->curso_id,
                        'seccion_id' => $mat->seccion_id, 'estudiante_id' => $est->id, 'docente_id' => $c->docente_id,
                        'periodo' => $ev, 'valor' => $valor, 'estado' => 'abierta',
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            }

            // Asistencia de los ultimos 20 dias habiles, con presencias, tardanzas, faltas y justificaciones
            $dia = Carbon::now();
            $n = 0;
            while ($n < 20) {
                $dia = $dia->copy()->subDay();
                if ($dia->isWeekend()) {
                    continue;
                }
                $r = mt_rand(1, 100);
                $estado = $r <= 72 ? 'presente' : ($r <= 84 ? 'tarde' : ($r <= 93 ? 'ausente' : 'justificado'));
                DB::table('asistencias')->insert([
                    'anio_escolar_id' => $anio->id, 'seccion_id' => $mat->seccion_id, 'estudiante_id' => $est->id,
                    'fecha' => $dia->toDateString(), 'estado' => $estado,
                    'hora_ingreso' => $estado === 'ausente' ? null : ($estado === 'tarde' ? '08:12:00' : '07:40:00'),
                    'justificada' => $estado === 'justificado', 'registrado_por' => $dirId,
                    'justificacion_motivo' => $estado === 'justificado' ? 'Cita medica' : null,
                    'justificacion_estado' => $estado === 'justificado' ? 'aprobada' : null,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                $n++;
            }
        }
    }

    private function pagos(AnioEscolar $anio, array $estudiantes, array $roles, ?int $dirId): void
    {
        // Las deudas de los alumnos de prueba las genera el seeder de deudas.
        $this->call(DeudaSeeder::class);

        // Familia 1: pensiones de marzo a mayo pagadas; la otra familia queda al dia solo con la matricula.
        $metodos = ['Efectivo', 'Yape', 'Transferencia', 'Plin'];
        $i = 0;
        foreach (['estudiante', 'hermano', 'inicial'] as $k) {
            $mat = $estudiantes[$k]->matriculas()->first();
            $deudas = Deuda::where('matricula_id', $mat->id)->orderBy('fecha_vencimiento')->get();
            $pagar = $k === 'inicial' ? $deudas->take(1) : $deudas->take($k === 'estudiante' ? 4 : 3);
            foreach ($pagar as $d) {
                $metodo = $metodos[$i++ % 4];
                $pago = DB::table('pagos')->insertGetId([
                    'anio_escolar_id' => $anio->id, 'monto' => $d->saldo, 'fecha_pago' => now()->subDays(10 + $i)->toDateString(),
                    'metodo' => json_encode([['metodo' => $metodo, 'monto' => (float) $d->saldo]]),
                    'numero_operacion' => $metodo === 'Efectivo' ? null : 'OP' . (7000 + $i), 'estado' => 'confirmado',
                    'usuario_registra_id' => $roles['Secretaria']?->id, 'comentario' => 'Pago de prueba',
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                DB::table('deuda_pagos')->insert(['deuda_id' => $d->id, 'pago_id' => $pago, 'monto_aplicado' => $d->saldo, 'created_at' => now(), 'updated_at' => now()]);
                $d->update(['saldo' => 0, 'estado' => 'pagado']);
            }
        }
    }

    private function convivencia(AnioEscolar $anio, array $estudiantes, array $roles, ?int $dirId): void
    {
        $docentes = User::role('Docente')->orderBy('id')->get();
        $e = $estudiantes['estudiante'];
        $mat = $e->matriculas()->first();
        $pivot = DB::table('seccion_curso')->where('seccion_id', $mat->seccion_id)->limit(3)->get();

        foreach ([['Leve', 'preventivo', 'Conversa en clase y distrae a sus companeros.', 'abierta'],
                  ['Moderada', 'correctivo', 'No presento la tarea por segunda vez consecutiva.', 'en_proceso'],
                  ['Grave', 'correctivo', 'Discusion con un companero durante el recreo.', 'cerrada']] as $n => [$grav, $tipo, $desc, $estado]) {
            $p = $pivot[$n];
            DB::table('incidencias')->insert([
                'anio_escolar_id' => $anio->id, 'seccion_id' => $mat->seccion_id, 'curso_id' => $p->curso_id, 'estudiante_id' => $e->id,
                'reportado_por' => $p->docente_id ?? $docentes[0]->id, 'fecha_reporte' => now()->subDays(12 - $n * 4)->toDateString(),
                'estado' => $estado, 'descripcion' => $desc, 'tipo' => $tipo, 'gravedad' => $grav,
                'seguimiento' => $estado === 'cerrada' ? 'Se hablo con el apoderado y se firmo compromiso.' : null,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        foreach ([['pendiente', 3, 'Rendimiento en Ingles', null], ['realizada', -9, 'Conducta en clase', 'El apoderado se comprometio a supervisar tareas.'],
                  ['confirmada', 6, 'Entrega de libretas', null]] as $n => [$est, $dias, $motivo, $res]) {
            DB::table('citaciones')->insert([
                'anio_escolar_id' => $anio->id, 'estudiante_id' => $e->id, 'docente_id' => $n === 0 ? (User::where('email', 'luis.miguel.mamani.mamani@ras.edu.pe')->value('id') ?? $docentes[0]->id) : $docentes[$n]->id, 'seccion_id' => $mat->seccion_id,
                'fecha' => now()->addDays($dias)->toDateString(), 'hora' => '15:30:00', 'motivo' => $motivo,
                'detalle' => 'Se solicita la presencia del apoderado.', 'estado' => $est,
                'confirmada_at' => $est === 'confirmada' ? now() : null, 'resultado' => $res,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $psico = $roles['Psicologia'];
        foreach ([['evaluacion', 'Evaluacion de atencion y concentracion', 'abierta', 'estudiante'],
                  ['familias', 'Entrevista con padres por conducta', 'en_seguimiento', 'estudiante'],
                  ['vocacional', 'Orientacion vocacional 3ro de secundaria', 'cerrada', 'estudiante'],
                  ['prevencion', 'Taller de habilidades sociales', 'cerrada', 'hermano']] as $n => [$area, $motivo, $est, $k]) {
            DB::table('psicologia_atenciones')->insert([
                'estudiante_id' => $estudiantes[$k]->id, 'area' => $area, 'motivo' => $motivo, 'fecha' => now()->subDays(20 - $n * 4)->toDateString(),
                'responsable' => $psico->name, 'estado' => $est, 'observacion' => 'Se observa buena disposicion.',
                'acuerdos' => 'Seguimiento mensual.', 'proxima_cita' => $est === 'cerrada' ? null : now()->addDays(14)->toDateString(),
                'confidencial' => $n === 1, 'registrado_por' => $psico->id, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $past = $roles['Pastoral'];
        foreach ([['test_pastoral', 'Aprobado', 'estudiante'], ['acompanamiento', 'Visita a la familia', 'sec1b'], ['carta_fe', 'Entregada', 'hermano']] as $n => [$tipo, $res, $k]) {
            DB::table('pastoral_registros')->insert([
                'estudiante_id' => $estudiantes[$k]->id, 'tipo' => $tipo, 'fecha' => now()->subDays(30 - $n * 7)->toDateString(),
                'responsable' => $past->name, 'observacion' => 'Registro de prueba.', 'resultado' => $res, 'registrado_por' => $past->id,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        DB::table('recuperaciones')->insert([
            'anio_escolar_id' => $anio->id, 'estudiante_id' => $estudiantes['sec1b']->id, 'curso_id' => $pivot[0]->curso_id, 'tipo' => 'refuerzo',
            'periodo' => 'Bimestre 1', 'fecha' => now()->subDays(5)->toDateString(), 'nota_original' => 9, 'nota_final' => 13, 'costo' => 30, 'pagado' => true,
            'observacion' => 'Refuerzo de prueba', 'registrado_por' => $dirId, 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('cartas_compromiso')->insert([
            'estudiante_id' => $e->id, 'apoderado_id' => DB::table('apoderado_estudiante')->where('estudiante_id', $e->id)->value('apoderado_id'),
            'anio' => (int) now()->year, 'titulo' => 'Compromiso de conducta', 'compromisos' => 'Supervisar tareas y asistir a las citaciones.',
            'firmada' => true, 'fecha_firma' => now()->subDays(8)->toDateString(), 'registrado_por' => $dirId, 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('informes_descriptivos')->insert([
            'anio_escolar_id' => $anio->id, 'estudiante_id' => $estudiantes['inicial']->id, 'docente_id' => $docentes[0]->docente?->id ?? 1,
            'tipo' => 'bimestral', 'periodo' => 'Bimestre 1', 'logros' => 'Reconoce las vocales y los numeros hasta el 10.',
            'dificultades' => 'Le cuesta compartir materiales.', 'recomendaciones' => 'Reforzar el trabajo en equipo.',
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function servicios(array $estudiantes, array $apoderados, array $roles, ?int $dirId): void
    {
        $bib = $roles['Bibliotecario'];
        $libros = [
            ['El Principito', 'Antoine de Saint-Exupery', 'Primaria'], ['Paco Yunque', 'Cesar Vallejo', 'Primaria'],
            ['Los Rios Profundos', 'Jose Maria Arguedas', 'Secundaria'], ['Cuentos Andinos', 'Varios', 'Inicial'],
            ['Matematica Divertida', 'Varios', 'Primaria'], ['Tradiciones Peruanas', 'Ricardo Palma', 'Secundaria'],
        ];
        $ids = [];
        foreach ($libros as $i => [$t, $a, $n]) {
            $ids[] = DB::table('biblioteca_libros')->insertGetId([
                'titulo' => $t, 'autor' => $a, 'editorial' => 'Editorial Escolar', 'codigo' => 'LIB-' . str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT),
                'nivel' => $n, 'ejemplares' => 3 + $i, 'activo' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        foreach ([['hermano', 1, 'terminado'], ['estudiante', 5, 'en_curso'], ['sec1b', 2, 'terminado'], ['inicial', 3, 'en_curso']] as $n => [$k, $li, $est]) {
            DB::table('biblioteca_lecturas')->insert([
                'estudiante_id' => $estudiantes[$k]->id, 'libro_id' => $ids[$li], 'titulo' => $libros[$li][0], 'autor' => $libros[$li][1],
                'editorial' => 'Editorial Escolar', 'tiempo_lectura' => 120, 'resumen' => $est === 'terminado' ? 'Resumen de prueba de la lectura.' : null,
                'fecha_inicio' => now()->subDays(20 - $n)->toDateString(), 'fecha_fin' => $est === 'terminado' ? now()->subDays(3)->toDateString() : null,
                'estado' => $est, 'registrado_por' => $bib->id, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $com = $roles['Comedor'];
        foreach ([['estudiante', 'comedor', 8.5, true], ['hermano', 'comedor', 8.5, true], ['inicial', 'propio', 0, false], ['sec1b', 'comedor', 8.5, false]] as $n => [$k, $origen, $monto, $pag]) {
            DB::table('comedor_registros')->insert([
                'fecha' => now()->subDays($n)->toDateString(), 'estudiante_id' => $estudiantes[$k]->id, 'origen' => $origen,
                'hora_recepcion' => '12:10:00', 'monto' => $monto, 'pagado' => $pag, 'observacion' => $origen === 'propio' ? 'Trae su lonchera' : null,
                'registrado_por' => $com->id, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    private function gestion(AnioEscolar $anio, array $roles, ?int $dirId): void
    {
        $docentes = Docente::whereNotNull('user_id')->where('especialidad', '!=', 'Auxiliar')->orderBy('id')->get();
        foreach ($docentes->take(6) as $i => $d) {
            for ($dia = 1; $dia <= 3; $dia++) {
                $fecha = now()->subDays($dia)->toDateString();
                if (now()->subDays($dia)->isWeekend()) {
                    continue;
                }
                DB::table('asistencias_docentes')->insert(['anio_escolar_id' => $anio->id, 'docente_id' => $d->id, 'fecha' => $fecha, 'tipo' => 'ENTRADA', 'registrado_por' => $roles['Secretaria']?->id, 'created_at' => $fecha . ' 07:' . (20 + $i * 3) . ':00', 'updated_at' => now()]);
                DB::table('asistencias_docentes')->insert(['anio_escolar_id' => $anio->id, 'docente_id' => $d->id, 'fecha' => $fecha, 'tipo' => 'SALIDA', 'registrado_por' => $roles['Secretaria']?->id, 'created_at' => $fecha . ' 14:05:00', 'updated_at' => now()]);
            }
        }
        $aux = $roles['Auxiliar'];
        foreach ([1, 2] as $dia) {
            $fecha = now()->subDays($dia)->toDateString();
            DB::table('asistencias_auxiliar')->insert(['anio_escolar_id' => $anio->id, 'user_id' => $aux->id, 'fecha' => $fecha, 'tipo' => 'ENTRADA', 'registrado_por' => $dirId, 'created_at' => $fecha . ' 07:15:00', 'updated_at' => now()]);
        }

        $cont = $roles['Contador'];
        foreach ([['ingreso', 'Pension', 'Pensiones del mes', 520.00], ['ingreso', 'Matricula', 'Matriculas 2026', 1260.00],
                  ['egreso', 'Servicios', 'Pago de luz y agua', 310.50], ['egreso', 'Materiales', 'Compra de material de oficina', 145.00]] as $n => [$tipo, $cat, $concepto, $monto]) {
            DB::table('ingresos_egresos')->insert([
                'tipo' => $tipo, 'subtipo' => null, 'categoria' => $cat, 'metodo_pago' => 'Efectivo', 'tipo_comprobante' => 'Recibo',
                'nro_comprobante' => 'R-' . (100 + $n), 'observaciones' => 'Registro de prueba', 'estado' => 'confirmado',
                'concepto' => $concepto, 'monto' => $monto, 'fecha' => now()->subDays(6 - $n)->toDateString(),
                'usuario_id' => $cont->id, 'anio_escolar_id' => $anio->id, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        foreach ([['Reunion de padres de familia - Bimestre 1', 'padres_familia', 'programada', 6], ['Coordinacion de docentes de secundaria', 'coordinacion_docentes', 'realizada', -4]] as [$t, $tipo, $est, $d]) {
            DB::table('reuniones')->insert([
                'tipo' => $tipo, 'titulo' => $t, 'agenda' => 'Avance academico y conducta.', 'fecha' => now()->addDays($d)->toDateString(),
                'lugar' => 'Auditorio', 'responsable' => $roles['CoordinadorGeneral']->name, 'estado' => $est,
                'acuerdos' => $est === 'realizada' ? 'Reforzar la comunicacion con las familias.' : null, 'notificada' => true,
                'registrado_por' => $dirId, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        DB::table('capacitaciones')->insert([
            'dirigido_a' => 'docentes', 'tipo' => 'capacitacion', 'titulo' => 'Evaluacion formativa', 'descripcion' => 'Taller para docentes.',
            'fecha_inicio' => now()->addDays(10)->toDateString(), 'fecha_fin' => now()->addDays(10)->toDateString(), 'lugar' => 'Aula de usos multiples',
            'facilitador' => 'Especialista UGEL', 'horas' => 4, 'registrado_por' => $dirId, 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('proyectos_pedagogicos')->insert([
            'anio_escolar_id' => $anio->id, 'titulo' => 'Feria de ciencias', 'tipo' => 'proyecto', 'nivel' => 'Secundaria',
            'descripcion' => 'Proyecto interdisciplinario de ciencia y tecnologia.', 'fecha_inicio' => now()->subDays(10)->toDateString(),
            'fecha_fin' => now()->addDays(40)->toDateString(), 'responsable' => $roles['CoordinadorAcademico']->name, 'estado' => 'en_curso',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        foreach ([['PAT-001', 'Laptop docente', 'equipo', 'Sala de profesores', 2400.00, 'operativo'], ['PAT-002', 'Proyector multimedia', 'equipo', 'Aula 3', 1800.00, 'mantenimiento'],
                  ['PAT-003', 'Pizarras acrilicas', 'mobiliario', 'Pasillo', 600.00, 'operativo']] as [$cod, $nom, $cat, $ubi, $val, $est]) {
            DB::table('activos')->insert([
                'codigo' => $cod, 'nombre' => $nom, 'categoria' => $cat, 'ubicacion' => $ubi, 'fecha_adquisicion' => now()->subYear()->toDateString(),
                'valor' => $val, 'estado' => $est, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $acaId = DB::table('academia_alumnos')->insertGetId([
            'anio_escolar_id' => $anio->id, 'tipo' => 'regular', 'nombres' => 'CARLOS', 'apellidos' => 'PRUEBA MENDOZA', 'dni' => '90000201',
            'telefono' => '988777666', 'area' => 'Ingenierias', 'pension' => 180, 'universidad_destino' => 'UNSA', 'activo' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('academia_alumnos')->insert([
            'anio_escolar_id' => $anio->id, 'tipo' => 'libre', 'nombres' => 'LUCIA', 'apellidos' => 'PRUEBA TORRES', 'dni' => '90000202',
            'area' => 'Biomedicas', 'pension' => 120, 'activo' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        foreach ([['Ingenierias', 'Matematica', 1], ['Ingenierias', 'Fisica', 3], ['Biomedicas', 'Biologia', 2]] as [$area, $curso, $dia]) {
            DB::table('academia_horarios')->insert([
                'area' => $area, 'curso' => $curso, 'dia' => $dia, 'hora_inicio' => '16:00:00', 'hora_fin' => '18:00:00',
                'docente' => 'Docente de academia', 'activo' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        DB::table('academia_evaluaciones')->insert([
            'alumno_id' => $acaId, 'titulo' => 'Simulacro 1', 'curso' => 'Matematica', 'fecha' => now()->subDays(7)->toDateString(),
            'puntaje' => 78, 'puntaje_maximo' => 100, 'observacion' => 'Buen avance.', 'created_at' => now(), 'updated_at' => now(),
        ]);
    }
}
