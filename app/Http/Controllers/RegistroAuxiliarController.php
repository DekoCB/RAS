<?php

namespace App\Http\Controllers;

use App\Models\AnioEscolar;
use App\Models\Capacidad;
use App\Models\Competencia;
use App\Models\Curso;
use App\Models\Institucion;
use App\Models\RegistroNota;
use App\Models\Seccion;
use App\Services\RegistroAuxiliar;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Registro auxiliar por bimestre, grado, seccion y curso.
 * SuperAdmin y Director lo consultan (SuperAdmin tambien lo edita); el docente ve y llena el de sus cursos.
 */
class RegistroAuxiliarController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $anio = AnioEscolar::where('activo', true)->first() ?? AnioEscolar::orderByDesc('id')->first();
        $bimestre = in_array((int) $request->input('bimestre'), [1, 2, 3, 4], true) ? (int) $request->input('bimestre') : 1;

        $asignaciones = $this->asignaciones($user, $anio?->id);
        $secciones = $asignaciones->groupBy('seccion_id')->map(fn ($f) => [
            'id' => $f->first()->seccion_id,
            'label' => $f->first()->grado . ' ' . $f->first()->seccion,
            'nivel' => $f->first()->nivel,
            'orden' => $f->first()->orden,
            'cursos' => $f->unique('curso_id')->map(fn ($x) => ['id' => $x->curso_id, 'nombre' => $x->curso])->sortBy('nombre')->values(),
        ])->sortBy(fn ($s) => [$s['nivel'] === 'Inicial' ? 0 : ($s['nivel'] === 'Primaria' ? 1 : 2), $s['orden'], $s['label']])->values();

        $seccionId = (int) $request->input('seccion_id');
        $cursoId = (int) $request->input('curso_id');
        $sel = $secciones->firstWhere('id', $seccionId);
        if ($sel && ! collect($sel['cursos'])->contains('id', $cursoId)) {
            $cursoId = 0;
        }

        $vista = [
            'anio' => $anio,
            'bimestre' => $bimestre,
            'secciones' => $secciones,
            'seccionId' => $sel ? $seccionId : 0,
            'cursoId' => $cursoId,
            'sidebar' => $this->sidebar($user),
            'registro' => null,
        ];

        if ($sel && $cursoId) {
            $vista['registro'] = $this->armar($anio, $bimestre, Seccion::with('grado')->find($seccionId), Curso::find($cursoId), $user);
        }

        return view('registro_auxiliar.index', $vista);
    }

    public function guardar(Request $request): JsonResponse
    {
        $d = $request->validate([
            'seccion_id' => 'required|integer', 'curso_id' => 'required|integer', 'bimestre' => 'required|integer|between:1,4',
            'estudiante_id' => 'required|integer', 'capacidad_id' => 'required|integer',
            'valor' => 'nullable|integer|between:0,20',
        ]);
        $anio = AnioEscolar::where('activo', true)->first();
        abort_unless($anio && $this->puedeEditar($request->user(), $anio->id, $d['seccion_id'], $d['curso_id']), 403);

        $seccion = Seccion::with('grado')->findOrFail($d['seccion_id']);
        $cap = Capacidad::with('competencia')->findOrFail($d['capacidad_id']);
        abort_unless($cap->competencia->curso_id == $d['curso_id'] && $cap->competencia->nivel === $seccion->grado->nivel, 422);
        abort_unless(DB::table('matriculas')->where('anio_escolar_id', $anio->id)->where('seccion_id', $seccion->id)->where('estudiante_id', $d['estudiante_id'])->exists(), 422);

        RegistroNota::updateOrCreate(
            ['bimestre' => $d['bimestre'], 'seccion_id' => $d['seccion_id'], 'curso_id' => $d['curso_id'], 'estudiante_id' => $d['estudiante_id'], 'capacidad_id' => $d['capacidad_id']],
            ['anio_escolar_id' => $anio->id, 'valor' => $d['valor'] ?? null, 'registrado_por_id' => $request->user()->id]
        );

        return response()->json(['ok' => true]);
    }

    /** Reemplaza competencias y capacidades del curso (por posicion, para no perder las notas ya cargadas). */
    public function estructura(Request $request)
    {
        $d = $request->validate(['seccion_id' => 'required|integer', 'curso_id' => 'required|integer', 'bimestre' => 'required|integer', 'estructura' => 'required|string|max:8000']);
        $anio = AnioEscolar::where('activo', true)->first();
        abort_unless($anio && $this->puedeEditar($request->user(), $anio->id, $d['seccion_id'], $d['curso_id']), 403);
        $nivel = Seccion::with('grado')->findOrFail($d['seccion_id'])->grado->nivel;

        $nuevas = [];
        foreach (preg_split('/\R/u', $d['estructura']) as $linea) {
            $linea = trim($linea);
            if ($linea === '') {
                continue;
            }
            if (Str::startsWith($linea, ['-', '•', '*'])) {
                if ($nuevas) {
                    $nuevas[array_key_last($nuevas)]['caps'][] = trim(ltrim($linea, '-•* '));
                }
            } else {
                $nuevas[] = ['nombre' => $linea, 'caps' => []];
            }
        }
        if (! $nuevas) {
            return back()->withErrors(['estructura' => 'Escribe al menos una competencia.']);
        }

        DB::transaction(function () use ($d, $nivel, $nuevas) {
            $actuales = Competencia::with('capacidades')->where('curso_id', $d['curso_id'])->where('nivel', $nivel)->orderBy('orden')->get()->values();
            foreach ($nuevas as $i => $n) {
                $comp = $actuales[$i] ?? null;
                $comp ? $comp->update(['orden' => $i + 1, 'nombre' => $n['nombre']])
                      : $comp = Competencia::create(['curso_id' => $d['curso_id'], 'nivel' => $nivel, 'orden' => $i + 1, 'nombre' => $n['nombre']]);
                $caps = $n['caps'] ?: [$n['nombre']];
                $viejas = $comp->capacidades()->get()->values();
                foreach ($caps as $j => $nombre) {
                    $c = $viejas[$j] ?? null;
                    $c ? $c->update(['orden' => $j + 1, 'nombre' => $nombre]) : $comp->capacidades()->create(['orden' => $j + 1, 'nombre' => $nombre]);
                }
                foreach ($viejas->slice(count($caps)) as $sobra) {
                    $sobra->delete();
                }
            }
            foreach ($actuales->slice(count($nuevas)) as $sobra) {
                $sobra->delete();
            }
        });

        return redirect()->route('registros.index', $request->only('seccion_id', 'curso_id', 'bimestre'))->with('status', 'Competencias y capacidades actualizadas.');
    }

    public function exportar(Request $request)
    {
        $anio = AnioEscolar::where('activo', true)->first();
        $seccion = Seccion::with('grado')->findOrFail((int) $request->input('seccion_id'));
        $curso = Curso::findOrFail((int) $request->input('curso_id'));
        abort_unless($anio && $this->asignaciones($request->user(), $anio->id)->contains(fn ($a) => $a->seccion_id == $seccion->id && $a->curso_id == $curso->id), 403);
        $bimestre = max(1, min(4, (int) $request->input('bimestre', 1)));
        $r = $this->armar($anio, $bimestre, $seccion, $curso, $request->user());

        $xl = new Spreadsheet();
        $ws = $xl->getActiveSheet()->setTitle(Str::limit($curso->nombre, 28, ''));
        $est = $r['estructura'];
        $nCols = 2 + $est->sum(fn ($c) => $c->capacidades->count() + 1) + 2;
        $ult = Coordinate::stringFromColumnIndex($nCols);
        $inst = Institucion::first();
        $ws->setCellValue('A1', 'INSTITUCIÓN EDUCATIVA PRIVADA "' . strtoupper($inst?->nombre ?: 'REAL AMERICAN SCHOOL') . '"');
        $ws->setCellValue('A2', 'REGISTRO AUXILIAR DE ' . strtoupper($curso->nombre) . ' - ' . $anio->nombre);
        $ws->setCellValue('A3', 'GRADO: ' . $seccion->grado->nombre . '   SECCIÓN: ' . $seccion->nombre . '   BIMESTRE ' . RegistroAuxiliar::BIMESTRES[$bimestre] . '   NIVEL: ' . strtoupper($seccion->grado->nivel) . '   DOCENTE: ' . ($r['docente'] ?: '-'));
        foreach ([1, 2, 3] as $f) {
            $ws->mergeCells("A{$f}:{$ult}{$f}");
        }
        $ws->getStyle('A1:A3')->getFont()->setBold(true);
        $ws->getStyle('A1:A3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $ws->setCellValue('A5', 'N°')->setCellValue('B5', 'APELLIDOS Y NOMBRES');
        $col = 3;
        foreach ($est as $comp) {
            $ini = $col;
            foreach ($comp->capacidades as $cap) {
                $ws->setCellValue([$col, 6], $cap->nombre);
                $col++;
            }
            $ws->setCellValue([$col, 6], 'LOGRO DE LA COMPET.');
            $ws->setCellValue([$ini, 5], $comp->nombre);
            $ws->mergeCells([$ini, 5, $col, 5]);
            $col++;
        }
        $ws->setCellValue([$col, 5], 'PROMEDIO BIMESTRE ' . RegistroAuxiliar::BIMESTRES[$bimestre]);
        $ws->setCellValue([$col + 1, 5], 'NIVEL DE LOGRO');
        $ws->mergeCells([$col, 5, $col, 6]);
        $ws->mergeCells([$col + 1, 5, $col + 1, 6]);
        $ws->mergeCells('A5:A6');
        $ws->mergeCells('B5:B6');
        $ws->getStyle("A5:{$ult}6")->applyFromArray(['font' => ['bold' => true], 'alignment' => ['wrapText' => true, 'horizontal' => 'center', 'vertical' => 'center'], 'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'DDE3F7']]]);
        $ws->getRowDimension(6)->setRowHeight(78);

        $fila = 7;
        foreach ($r['filas'] as $i => $f) {
            $ws->setCellValue([1, $fila], $i + 1)->setCellValue([2, $fila], $f['nombre']);
            $col = 3;
            foreach ($est as $comp) {
                foreach ($comp->capacidades as $cap) {
                    $v = $f['valores'][$cap->id] ?? null;
                    if ($v !== null) {
                        $ws->setCellValue([$col, $fila], $v);
                    }
                    $col++;
                }
                $ws->setCellValue([$col, $fila], $f['calculo']['logros'][$comp->id]);
                $ws->getStyle([$col, $fila])->getFont()->setBold(true);
                $col++;
            }
            $ws->setCellValue([$col, $fila], $f['calculo']['promedio'])->setCellValue([$col + 1, $fila], $f['calculo']['nivel']);
            $fila++;
        }
        $ws->getStyle("A5:{$ult}" . ($fila - 1))->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $ws->getColumnDimension('A')->setWidth(5);
        $ws->getColumnDimension('B')->setWidth(40);
        for ($c = 3; $c <= $nCols; $c++) {
            $ws->getColumnDimensionByColumn($c)->setWidth($c >= $nCols - 1 ? 16 : 13);
        }

        $s = $r['resumen'];
        $fila += 1;
        foreach ([
            ['PUNTAJE', $s['puntaje']], ['PROMEDIO MAYOR', $s['mayor']], ['PROMEDIO DE LA SECCIÓN', $s['promedio']], ['PROMEDIO MENOR', $s['menor']],
            ['MATRICULADOS', $s['matriculados']], ['EVALUADOS', $s['evaluados']], ['NO EVALUADOS', $s['no_evaluados']],
            ['APROBADOS', $s['aprobados']], ['DESAPROBADOS', $s['desaprobados']],
        ] as [$et, $val]) {
            $ws->setCellValue([2, $fila], $et)->setCellValue([3, $fila], $val);
            $fila++;
        }
        foreach ($s['bandas'] as $rango => $b) {
            $ws->setCellValue([2, $fila], 'Niveles de logro ' . $rango)->setCellValue([3, $fila], $b['f'])->setCellValue([4, $fila], $b['pct'] . '%');
            $fila++;
        }
        $ws->setCellValue([2, $fila + 2], 'Docente: ' . ($r['docente'] ?: ''));
        $ws->setCellValue([5, $fila + 2], 'Dirección');

        $nombre = 'Registro auxiliar ' . Str::ascii($curso->nombre) . ' ' . Str::ascii($seccion->grado->nombre . ' ' . $seccion->nombre) . ' Bim ' . RegistroAuxiliar::BIMESTRES[$bimestre] . '.xlsx';

        return response()->streamDownload(function () use ($xl) {
            (new Xlsx($xl))->save('php://output');
        }, $nombre, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    /** Carga las notas desde el Excel del colegio (mismo formato del registro auxiliar). Crea las competencias si el curso aun no las tiene. */
    public function importar(Request $request)
    {
        $d = $request->validate(['seccion_id' => 'required|integer', 'curso_id' => 'required|integer', 'bimestre' => 'required|integer|between:1,4', 'archivo' => 'required|file|mimes:xlsx,xls|max:5120']);
        $anio = AnioEscolar::where('activo', true)->first();
        abort_unless($anio && $this->puedeEditar($request->user(), $anio->id, $d['seccion_id'], $d['curso_id']), 403);
        $seccion = Seccion::with('grado')->findOrFail($d['seccion_id']);
        $curso = Curso::findOrFail($d['curso_id']);
        $volver = ['seccion_id' => $seccion->id, 'curso_id' => $curso->id, 'bimestre' => $d['bimestre']];

        try {
            $libro = IOFactory::load($request->file('archivo')->getRealPath());
        } catch (\Throwable $e) {
            return redirect()->route('registros.index', $volver)->withErrors(['archivo' => 'No se pudo leer el Excel.']);
        }
        $clave = Str::lower(Str::ascii($curso->nombre));
        $hoja = null;
        foreach ($libro->getAllSheets() as $h) {
            $t = Str::lower(Str::ascii($h->getTitle()));
            if (Str::contains($clave, $t) || Str::contains($t, Str::substr($clave, 0, 5))) {
                $hoja = $h;
                break;
            }
        }
        $hoja ??= $libro->getSheet(0);

        // Cabecera: fila 12 con las capacidades y columnas "LOGRO DE LA COMPET." que cierran cada competencia.
        $grupos = [];
        $ini = 3;
        for ($c = 3; $c <= 40; $c++) {
            $t = trim((string) $hoja->getCell([$c, 12])->getValue());
            if (Str::startsWith(Str::upper($t), 'LOGRO')) {
                $caps = [];
                for ($k = $ini; $k < $c; $k++) {
                    $x = trim((string) $hoja->getCell([$k, 12])->getValue());
                    if ($x !== '') {
                        $caps[$k] = $x;
                    }
                }
                $nombre = '';
                for ($k = $ini; $k < $c && $nombre === ''; $k++) {
                    $nombre = trim((string) $hoja->getCell([$k, 11])->getValue());
                }
                $nombre = $nombre ?: trim((string) $hoja->getCell([$ini, 10])->getValue());
                if ($nombre !== '') {
                    $grupos[] = ['nombre' => $nombre, 'cols' => $caps ?: [$ini => $nombre]];
                }
                $ini = $c + 1;
            }
        }
        if (! $grupos) {
            return redirect()->route('registros.index', $volver)->withErrors(['archivo' => 'No encontré las competencias en el Excel (se espera el formato del registro auxiliar).']);
        }

        $estructura = RegistroAuxiliar::estructura($curso->id, $seccion->grado->nivel);
        if ($estructura->isEmpty()) {
            foreach ($grupos as $i => $g) {
                $comp = Competencia::create(['curso_id' => $curso->id, 'nivel' => $seccion->grado->nivel, 'orden' => $i + 1, 'nombre' => $g['nombre']]);
                foreach (array_values($g['cols']) as $j => $nombre) {
                    $comp->capacidades()->create(['orden' => $j + 1, 'nombre' => $nombre]);
                }
            }
            $estructura = RegistroAuxiliar::estructura($curso->id, $seccion->grado->nivel);
        }
        // Cada competencia del curso toma su grupo de columnas del Excel por nombre (el Excel junta varios cursos en una hoja).
        $limpio = fn ($t) => Str::lower(preg_replace('/\s+/', ' ', Str::ascii(trim((string) $t))));
        $capIds = [];
        foreach ($estructura as $i => $comp) {
            $g = collect($grupos)->first(fn ($x) => $limpio($x['nombre']) === $limpio($comp->nombre))
                ?? (count($grupos) === $estructura->count() ? $grupos[$i] : null);
            if (! $g) {
                continue;
            }
            foreach (array_keys($g['cols']) as $j => $col) {
                if ($cap = $comp->capacidades[$j] ?? null) {
                    $capIds[$col] = $cap->id;
                }
            }
        }
        if (! $capIds) {
            return redirect()->route('registros.index', $volver)->withErrors(['archivo' => 'Ninguna competencia de este curso coincide con las del Excel. Revisa los nombres en “Competencias y capacidades”.']);
        }

        $alumnos = $this->estudiantes($anio->id, $seccion->id);
        $norm = fn ($s) => collect(preg_split('/[\s,]+/', Str::upper(Str::ascii((string) $s)), -1, PREG_SPLIT_NO_EMPTY))->sort()->values()->all();
        $indice = $alumnos->map(fn ($a) => ['id' => $a->id, 'tokens' => $norm($a->apellidos . ' ' . $a->nombres)]);

        $cargados = 0;
        $sinCoincidir = [];
        for ($f = 13; $f <= 80; $f++) {
            $nom = trim((string) $hoja->getCell([2, $f])->getValue());
            if ($nom === '' || ! is_numeric($hoja->getCell([1, $f])->getValue())) {
                continue;
            }
            $tk = $norm($nom);
            $mejor = null;
            $puntaje = 0;
            foreach ($indice as $a) {
                $comun = count(array_intersect($tk, $a['tokens']));
                $p = $comun / max(count($tk), count($a['tokens']), 1);
                if ($p > $puntaje) {
                    $puntaje = $p;
                    $mejor = $a;
                }
            }
            if (! $mejor || $puntaje < 0.6) {
                $sinCoincidir[] = $nom;

                continue;
            }
            foreach ($capIds as $col => $capId) {
                $celda = $hoja->getCell([$col, $f]);
                $v = $celda->getValue();
                if ($celda->isFormula() || ! is_numeric($v)) {
                    continue;
                }
                RegistroNota::updateOrCreate(
                    ['bimestre' => $d['bimestre'], 'seccion_id' => $seccion->id, 'curso_id' => $curso->id, 'estudiante_id' => $mejor['id'], 'capacidad_id' => $capId],
                    ['anio_escolar_id' => $anio->id, 'valor' => max(0, min(20, (int) round((float) $v))), 'registrado_por_id' => $request->user()->id]
                );
            }
            $cargados++;
        }

        $msg = "Notas cargadas para {$cargados} estudiantes.";
        if ($sinCoincidir) {
            $msg .= ' No coincidieron con la sección: ' . implode('; ', array_slice($sinCoincidir, 0, 6)) . (count($sinCoincidir) > 6 ? '…' : '') . '.';
        }

        return redirect()->route('registros.index', $volver)->with('status', $msg);
    }

    // ───────────────────────── apoyo ─────────────────────────

    private function armar(?AnioEscolar $anio, int $bimestre, Seccion $seccion, Curso $curso, $user): array
    {
        $estructura = RegistroAuxiliar::estructura($curso->id, $seccion->grado->nivel);
        $alumnos = $this->estudiantes($anio->id, $seccion->id);
        $notas = RegistroNota::where('anio_escolar_id', $anio->id)->where('bimestre', $bimestre)
            ->where('seccion_id', $seccion->id)->where('curso_id', $curso->id)->get()
            ->groupBy('estudiante_id')->map(fn ($g) => $g->pluck('valor', 'capacidad_id')->all());

        $filas = [];
        foreach ($alumnos as $a) {
            $valores = $notas[$a->id] ?? [];
            $filas[] = ['id' => $a->id, 'nombre' => trim($a->apellidos . ', ' . $a->nombres), 'valores' => $valores, 'calculo' => RegistroAuxiliar::calcular($estructura, $valores)];
        }
        $docente = DB::table('seccion_curso')->join('users', 'users.id', '=', 'seccion_curso.docente_id')
            ->where('seccion_curso.anio_escolar_id', $anio->id)->where('seccion_id', $seccion->id)->where('curso_id', $curso->id)
            ->orderByDesc('seccion_curso.periodo_academico_id')->value('users.name');

        return [
            'seccion' => $seccion, 'curso' => $curso, 'estructura' => $estructura, 'filas' => $filas, 'docente' => $docente,
            'editable' => $this->puedeEditar($user, $anio->id, $seccion->id, $curso->id),
            'resumen' => RegistroAuxiliar::resumen(array_map(fn ($f) => $f['calculo']['promedio'], $filas), count($filas)),
            'estructuraTexto' => $estructura->map(fn ($c) => $c->nombre . "\n" . $c->capacidades->map(fn ($k) => '- ' . $k->nombre)->implode("\n"))->implode("\n"),
        ];
    }

    private function estudiantes(int $anioId, int $seccionId)
    {
        return DB::table('matriculas')->join('estudiantes', 'estudiantes.id', '=', 'matriculas.estudiante_id')
            ->where('matriculas.anio_escolar_id', $anioId)->where('matriculas.seccion_id', $seccionId)->where('matriculas.estado', 'activa')
            ->orderBy('estudiantes.apellidos')->orderBy('estudiantes.nombres')
            ->get(['estudiantes.id', 'estudiantes.apellidos', 'estudiantes.nombres']);
    }

    /** Secciones y cursos asignados (todos para SuperAdmin y Director; solo los propios para el docente). */
    private function asignaciones($user, ?int $anioId)
    {
        if (! $anioId) {
            return collect();
        }
        $q = DB::table('seccion_curso')
            ->join('secciones', 'secciones.id', '=', 'seccion_curso.seccion_id')
            ->join('grados', 'grados.id', '=', 'secciones.grado_id')
            ->join('cursos', 'cursos.id', '=', 'seccion_curso.curso_id')
            ->where('seccion_curso.anio_escolar_id', $anioId)
            ->select('seccion_curso.seccion_id', 'seccion_curso.curso_id', 'cursos.nombre as curso', 'secciones.nombre as seccion', 'grados.nombre as grado', 'grados.nivel', 'grados.orden');
        if (! $user->hasAnyRole(['SuperAdmin', 'Director'])) {
            $q->where('seccion_curso.docente_id', $user->id);
        }

        return $q->distinct()->get();
    }

    private function puedeEditar($user, int $anioId, int $seccionId, int $cursoId): bool
    {
        if ($user->hasRole('SuperAdmin')) {
            return true;
        }

        return $user->hasRole('Docente') && DB::table('seccion_curso')->where('anio_escolar_id', $anioId)
            ->where('seccion_id', $seccionId)->where('curso_id', $cursoId)->where('docente_id', $user->id)->exists();
    }

    private function sidebar($user): string
    {
        return match (true) {
            $user->hasRole('SuperAdmin') => 'admin.partials.sidebar',
            $user->hasRole('Director') => 'director.partials.sidebar',
            default => 'docente.partials.sidebar',
        };
    }
}
