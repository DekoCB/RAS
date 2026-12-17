<?php

namespace App\Http\Controllers\Secretaria;

use App\Http\Controllers\Controller;
use App\Models\AnioEscolar;
use App\Models\Apoderado;
use App\Models\Estudiante;
use App\Models\Grado;
use App\Models\Matricula;
use App\Models\PeriodoAcademico;
use App\Models\Seccion;
use App\Models\User;
use App\Services\AuditoriaService;
use App\Services\PlantillaAlumnos;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/** Carga masiva de alumnos matriculados desde Excel: plantilla, vista previa con errores y confirmacion. */
class ImportarAlumnosController extends Controller
{
    private const MAX_FILAS = 500;
    private const CLAVE_SESION = 'importar_alumnos';

    public function index(Request $request)
    {
        $anio = $this->anio();

        return view('secretaria.estudiantes.importar', [
            'anio' => $anio,
            'vista' => session(self::CLAVE_SESION . '.vista'),
            'resultado' => session(self::CLAVE_SESION . '.resultado'),
        ]);
    }

    public function plantilla()
    {
        return $this->descargar(PlantillaAlumnos::generar(), 'plantilla-alumnos-ras.xlsx');
    }

    public function previsualizar(Request $request)
    {
        $request->validate(['archivo' => ['required', 'file', 'mimes:xlsx,xls', 'max:5120']], [
            'archivo.required' => 'Elige el archivo Excel con los alumnos.',
            'archivo.mimes' => 'El archivo debe ser Excel (.xlsx).',
        ]);
        $anio = $this->anio();
        if (! $anio) {
            return back()->withErrors(['archivo' => 'No hay un año escolar activo.']);
        }

        try {
            $libro = IOFactory::load($request->file('archivo')->getRealPath());
            $hoja = $libro->getSheetByName('Alumnos') ?? $libro->getSheet(0);
        } catch (\Throwable $e) {
            return back()->withErrors(['archivo' => 'No se pudo leer el archivo. Usa la plantilla oficial.']);
        }

        $filas = [];
        $ultima = min($hoja->getHighestDataRow(), PlantillaAlumnos::FILA_FIN);
        for ($r = PlantillaAlumnos::FILA_INICIO; $r <= $ultima; $r++) {
            $fila = ['_fila' => $r];
            $vacia = true;
            foreach (PlantillaAlumnos::COLUMNAS as $i => [$clave]) {
                $celda = $hoja->getCell(\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i + 1) . $r);
                $valor = $clave === 'fecha_nacimiento' ? $this->fecha($celda) : $this->texto($celda->getValue());
                $fila[$clave] = $valor;
                if ($valor !== null && $valor !== '') {
                    $vacia = false;
                }
            }
            if (! $vacia) {
                $filas[] = $fila;
            }
        }
        if (! $filas) {
            return back()->withErrors(['archivo' => 'El archivo no tiene alumnos desde la fila 6.']);
        }
        if (count($filas) > self::MAX_FILAS) {
            return back()->withErrors(['archivo' => 'Máximo ' . self::MAX_FILAS . ' alumnos por archivo.']);
        }

        $vista = $this->validar($filas, $anio);
        session([self::CLAVE_SESION => ['vista' => $vista, 'resultado' => null]]);

        return redirect()->route('secretaria.estudiantes.importar');
    }

    public function confirmar(Request $request)
    {
        $vista = session(self::CLAVE_SESION . '.vista');
        abort_unless($vista, 404);
        $anio = $this->anio();
        $periodo = $anio ? (PeriodoAcademico::actualParaAnio($anio->id) ?? PeriodoAcademico::where('anio_escolar_id', $anio->id)->orderBy('orden')->first()) : null;
        if (! $anio || ! $periodo) {
            return back()->withErrors(['archivo' => 'El año escolar no tiene periodos académicos.']);
        }

        $creados = [];
        $actualizados = 0;
        $fallos = [];
        $prefijo = 'RAS' . substr(preg_replace('/\D/', '', (string) $anio->nombre), -2);
        $siguiente = (int) DB::table('estudiantes')->where('codigo', 'like', $prefijo . '%')
            ->selectRaw('max(cast(substr(codigo, ' . (strlen($prefijo) + 1) . ') as unsigned)) m')->value('m');

        foreach ($vista['filas'] as $f) {
            if ($f['errores']) {
                continue;
            }
            try {
                DB::transaction(function () use ($f, $anio, $periodo, $request, $prefijo, &$siguiente, &$creados, &$actualizados) {
                    $estudiante = $f['estudiante_id'] ? Estudiante::find($f['estudiante_id']) : null;
                    if (! $estudiante) {
                        $codigo = $f['dni'] ?: $prefijo . str_pad((string) ++$siguiente, 4, '0', STR_PAD_LEFT);
                        $correo = strtolower($codigo) . '@ras.edu.pe';
                        for ($n = 2; User::where('email', $correo)->exists(); $n++) {
                            $correo = strtolower($codigo) . $n . '@ras.edu.pe';
                        }
                        $user = User::create(['name' => $f['apellidos'] . ' ' . $f['nombres'], 'email' => $correo, 'dni' => $codigo, 'password' => $codigo]);
                        $user->assignRole('Estudiante');
                        $estudiante = Estudiante::create([
                            'user_id' => $user->id, 'codigo' => $codigo, 'dni' => $f['dni'] ?: $codigo,
                            'nombres' => $f['nombres'], 'apellidos' => $f['apellidos'], 'fecha_nacimiento' => $f['fecha_nacimiento'],
                            'sexo' => $f['sexo'], 'direccion' => $f['direccion'], 'ciudad' => $f['ciudad'], 'estado' => 'activo',
                        ]);
                        $creados[] = ['alumno' => $f['apellidos'] . ', ' . $f['nombres'], 'grado' => $f['destino'], 'usuario' => $codigo, 'clave' => $codigo];
                    } else {
                        $actualizados++;
                    }

                    Matricula::updateOrCreate(
                        ['anio_escolar_id' => $anio->id, 'periodo_academico_id' => $periodo->id, 'estudiante_id' => $estudiante->id],
                        [
                            'grado_id' => $f['grado_id'], 'seccion_id' => $f['seccion_id'], 'situacion_alumno' => $f['situacion'],
                            'institucion_procedencia' => $f['procedencia'], 'repitente' => $f['repitente'], 'fecha_matricula' => now()->toDateString(),
                            'estado' => Matricula::ESTADO_ACTIVA, 'registrado_por_id' => $request->user()->id,
                        ]
                    );

                    if ($f['apo_apellidos'] && $f['apo_nombres']) {
                        $apo = $f['apo_dni'] ? Apoderado::where('dni', $f['apo_dni'])->first() : null;
                        $apo ??= Apoderado::create([
                            'nombres' => $f['apo_nombres'], 'apellidos' => $f['apo_apellidos'], 'dni' => $f['apo_dni'],
                            'telefono' => $f['apo_telefono'], 'email' => $f['apo_email'],
                        ]);
                        if (! $estudiante->apoderados()->where('apoderados.id', $apo->id)->exists()) {
                            $estudiante->apoderados()->attach($apo->id, ['relacion' => $f['parentesco'] ?: 'Apoderado', 'principal' => ! $estudiante->apoderados()->exists()]);
                        }
                    }
                });
            } catch (\Throwable $e) {
                report($e);
                $fallos[] = 'Fila ' . $f['fila'] . ' (' . $f['apellidos'] . ', ' . $f['nombres'] . '): no se pudo guardar. ' . Str::limit($e->getMessage(), 160);
            }
        }

        AuditoriaService::log($request->user()->id, 'importar_alumnos', 'estudiantes', 0, ['creados' => count($creados), 'actualizados' => $actualizados, 'fallos' => count($fallos)], $request);
        session([self::CLAVE_SESION => ['vista' => null, 'resultado' => ['creados' => $creados, 'actualizados' => $actualizados, 'fallos' => $fallos]]]);

        return redirect()->route('secretaria.estudiantes.importar');
    }

    /** Excel con usuario y clave de los alumnos creados en la ultima importacion. */
    public function credenciales()
    {
        $creados = session(self::CLAVE_SESION . '.resultado.creados');
        abort_unless($creados, 404);

        $libro = new Spreadsheet();
        $h = $libro->getActiveSheet()->setTitle('Credenciales');
        $h->setShowGridlines(false);
        foreach (['A' => 40, 'B' => 26, 'C' => 18, 'D' => 18] as $c => $w) {
            $h->getColumnDimension($c)->setWidth($w);
        }
        $h->mergeCells('A1:D1');
        $h->setCellValue('A1', 'R.A.S · Usuario y clave de alumnos nuevos');
        $h->getStyle('A1:D1')->applyFromArray(['font' => ['bold' => true, 'size' => 15, 'color' => ['rgb' => 'FFFFFF']], 'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0B1644']], 'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'indent' => 1]]);
        $h->getRowDimension(1)->setRowHeight(32);
        foreach (['Alumno', 'Grado y sección', 'Usuario', 'Clave'] as $i => $t) {
            $h->setCellValue(chr(65 + $i) . '3', $t);
        }
        $h->getStyle('A3:D3')->applyFromArray(['font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']], 'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FC0000']]]);
        $r = 4;
        foreach ($creados as $c) {
            $h->setCellValue("A{$r}", $c['alumno'])->setCellValue("B{$r}", $c['grado']);
            $h->setCellValueExplicit("C{$r}", $c['usuario'], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $h->setCellValueExplicit("D{$r}", $c['clave'], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            if ($r % 2) {
                $h->getStyle("A{$r}:D{$r}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F7F8FD');
            }
            $r++;
        }

        return $this->descargar($libro, 'credenciales-alumnos-nuevos.xlsx');
    }

    public function limpiar()
    {
        session()->forget(self::CLAVE_SESION);

        return redirect()->route('secretaria.estudiantes.importar');
    }

    // ───────────────────────── apoyo ─────────────────────────

    private function anio(): ?AnioEscolar
    {
        return AnioEscolar::where('activo', true)->first() ?? AnioEscolar::orderByDesc('fecha_inicio')->first();
    }

    private function texto($v): ?string
    {
        if ($v === null) {
            return null;
        }
        if (is_float($v) && floor($v) == $v) {
            $v = (string) (int) $v;
        }
        $t = trim(preg_replace('/\s+/u', ' ', (string) $v));

        return $t === '' ? null : $t;
    }

    private function fecha($celda): ?string
    {
        $v = $celda->getValue();
        if ($v === null || $v === '') {
            return null;
        }
        try {
            if (is_numeric($v)) {
                return ExcelDate::excelToDateTimeObject((float) $v)->format('Y-m-d');
            }
            $t = trim((string) $v);
            if (preg_match('~^(\d{1,2})[/\-.](\d{1,2})[/\-.](\d{4})$~', $t, $m)) {
                return checkdate((int) $m[2], (int) $m[1], (int) $m[3]) ? sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]) : 'invalida:' . $t;
            }
            return preg_match('~^\d{4}-\d{2}-\d{2}$~', $t) ? $t : 'invalida:' . $t;
        } catch (\Throwable $e) {
            return 'invalida:' . $v;
        }
    }

    /** Valida cada fila contra el año escolar activo y marca si el alumno es nuevo o ya existe. */
    private function validar(array $filas, AnioEscolar $anio): array
    {
        $nombresGrado = fn (string $nivel, int $g) => $nivel === 'Inicial'
            ? 'Inicial ' . $g . ' años'
            : [1 => '1ro', 2 => '2do', 3 => '3ro', 4 => '4to', 5 => '5to', 6 => '6to'][$g] . ' de ' . $nivel;
        $rango = ['Inicial' => [2, 5], 'Primaria' => [1, 6], 'Secundaria' => [1, 5]];
        $niveles = ['inicial' => 'Inicial', 'primaria' => 'Primaria', 'secundaria' => 'Secundaria'];

        $grados = Grado::all()->keyBy('nombre');
        $secciones = Seccion::where('anio_escolar_id', $anio->id)->get()->groupBy('grado_id');
        $dnisArchivo = [];
        $salida = [];
        $faltantes = [];
        $resumen = ['nuevos' => 0, 'existentes' => 0, 'errores' => 0];

        foreach ($filas as $f) {
            $e = [];
            $f['apellidos'] = $f['apellidos'] ? mb_strtoupper($f['apellidos']) : null;
            $f['nombres'] = $f['nombres'] ? mb_strtoupper($f['nombres']) : null;
            $f['apo_apellidos'] = $f['apo_apellidos'] ? mb_strtoupper($f['apo_apellidos']) : null;
            $f['apo_nombres'] = $f['apo_nombres'] ? mb_strtoupper($f['apo_nombres']) : null;

            foreach (['apellidos' => 'Falta el apellido', 'nombres' => 'Falta el nombre', 'nivel' => 'Falta el nivel', 'grado' => 'Falta el grado', 'seccion' => 'Falta la sección'] as $k => $msg) {
                if (! $f[$k]) {
                    $e[] = $msg;
                }
            }
            if ($f['dni'] && ! preg_match('/^\d{8}$/', $f['dni'])) {
                $e[] = 'El DNI debe tener 8 dígitos';
            }
            if ($f['dni']) {
                if (isset($dnisArchivo[$f['dni']])) {
                    $e[] = 'DNI repetido en la fila ' . $dnisArchivo[$f['dni']];
                } else {
                    $dnisArchivo[$f['dni']] = $f['_fila'];
                }
            }
            if ($f['fecha_nacimiento'] && str_starts_with($f['fecha_nacimiento'], 'invalida:')) {
                $e[] = 'Fecha de nacimiento no válida (usa día/mes/año)';
                $f['fecha_nacimiento'] = null;
            }
            $sexo = $f['sexo'] ? strtoupper(substr($f['sexo'], 0, 1)) : null;
            if ($sexo && ! in_array($sexo, ['M', 'F'], true)) {
                $e[] = 'Sexo debe ser M o F';
                $sexo = null;
            }
            $f['sexo'] = $sexo;

            $nivel = $f['nivel'] ? ($niveles[mb_strtolower($f['nivel'])] ?? null) : null;
            if ($f['nivel'] && ! $nivel) {
                $e[] = 'Nivel no válido (Inicial, Primaria o Secundaria)';
            }
            $gradoNum = $f['grado'] && ctype_digit($f['grado']) ? (int) $f['grado'] : null;
            $gradoId = $seccionId = null;
            $destino = trim(($f['nivel'] ?? '') . ' ' . ($f['grado'] ?? '') . ' ' . ($f['seccion'] ?? ''));
            if ($nivel && $f['grado']) {
                if (! $gradoNum || $gradoNum < $rango[$nivel][0] || $gradoNum > $rango[$nivel][1]) {
                    $e[] = "Grado no válido para {$nivel} ({$rango[$nivel][0]} a {$rango[$nivel][1]})";
                } else {
                    $grado = $grados[$nombresGrado($nivel, $gradoNum)] ?? null;
                    if (! $grado) {
                        $e[] = 'El grado no existe en el sistema';
                    } elseif ($f['seccion']) {
                        $sec = ($secciones[$grado->id] ?? collect())->first(fn ($s) => mb_strtoupper($s->nombre) === mb_strtoupper($f['seccion']));
                        if (! $sec) {
                            $e[] = "No existe la sección {$f['seccion']} en {$grado->nombre} ({$anio->nombre})";
                            $faltantes[$grado->nombre . ' · sección ' . mb_strtoupper($f['seccion'])][] = $f['_fila'];
                        } else {
                            $gradoId = $grado->id;
                            $seccionId = $sec->id;
                            $destino = $grado->nombre . ' · ' . $sec->nombre;
                        }
                    }
                }
            }

            $sit = $f['situacion'] ? ucfirst(mb_strtolower($f['situacion'])) : 'Nuevo ingreso';
            if ($sit === 'Continuador') {
                $sit = 'Promovido';
            }
            $rep = $f['repitente'] && in_array(mb_strtolower($f['repitente']), ['si', 'sí', 's', '1', 'true'], true);

            $parentescos = ['padre' => 'Padre', 'madre' => 'Madre', 'apoderado' => 'Apoderado', 'apoderada' => 'Apoderado', 'tutor' => 'Apoderado'];
            $parentesco = $f['parentesco'] ? ($parentescos[mb_strtolower($f['parentesco'])] ?? null) : null;
            if ($f['parentesco'] && ! $parentesco) {
                $e[] = 'Parentesco debe ser Padre, Madre o Apoderado';
            }
            $conApo = $f['apo_apellidos'] || $f['apo_nombres'] || $f['apo_dni'] || $f['apo_telefono'] || $f['apo_email'];
            if ($conApo && (! $f['apo_apellidos'] || ! $f['apo_nombres'])) {
                $e[] = 'Apoderado: faltan apellidos o nombres';
            }
            if ($f['apo_dni'] && ! preg_match('/^\d{8}$/', $f['apo_dni'])) {
                $e[] = 'DNI del apoderado debe tener 8 dígitos';
            }
            if ($f['apo_email'] && ! filter_var($f['apo_email'], FILTER_VALIDATE_EMAIL)) {
                $e[] = 'Correo del apoderado no válido';
            }

            // Alumno existente: por DNI, o por apellidos y nombres cuando no hay DNI
            $existente = null;
            if ($f['apellidos'] && $f['nombres']) {
                $existente = $f['dni']
                    ? Estudiante::where('dni', $f['dni'])->first()
                    : Estudiante::whereRaw('upper(apellidos) = ? and upper(nombres) = ?', [$f['apellidos'], $f['nombres']])->first();
                if (! $existente && $f['dni'] && User::where('dni', $f['dni'])->exists()) {
                    $e[] = 'El DNI ya pertenece a otro usuario del sistema';
                }
            }

            $estado = $e ? 'error' : ($existente ? 'existente' : 'nuevo');
            $resumen[$estado === 'error' ? 'errores' : ($estado === 'nuevo' ? 'nuevos' : 'existentes')]++;
            $salida[] = [
                'fila' => $f['_fila'], 'apellidos' => $f['apellidos'], 'nombres' => $f['nombres'], 'dni' => $f['dni'], 'fecha_nacimiento' => $f['fecha_nacimiento'],
                'sexo' => $f['sexo'], 'direccion' => $f['direccion'], 'ciudad' => $f['ciudad'], 'destino' => $destino, 'grado_id' => $gradoId, 'seccion_id' => $seccionId,
                'situacion' => $sit, 'procedencia' => $f['procedencia'], 'repitente' => $rep,
                'parentesco' => $parentesco, 'apo_apellidos' => $f['apo_apellidos'], 'apo_nombres' => $f['apo_nombres'], 'apo_dni' => $f['apo_dni'],
                'apo_telefono' => $f['apo_telefono'], 'apo_email' => $f['apo_email'],
                'estudiante_id' => $existente?->id, 'estado' => $estado, 'errores' => $e,
            ];
        }

        return ['filas' => $salida, 'resumen' => $resumen, 'anio' => $anio->nombre, 'faltantes' => $faltantes];
    }

    private function descargar(Spreadsheet $libro, string $nombre)
    {
        $tmp = tempnam(sys_get_temp_dir(), 'ras');
        (new Xlsx($libro))->save($tmp);

        return response()->download($tmp, $nombre, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])->deleteFileAfterSend(true);
    }
}
