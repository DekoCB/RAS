<?php

namespace App\Http\Controllers\Secretaria;

use App\Http\Controllers\Controller;
use App\Models\Asistencia;
use App\Models\Grado;
use App\Models\Seccion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class AsistenciaController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:asistencia.ver')->only(['index', 'excel']);
    }

    public function index(Request $request)
    {
        $asistencias = $this->consulta($request)
            ->orderByDesc('fecha')
            ->paginate(15)
            ->withQueryString();

        $secciones = Seccion::with('grado')->orderBy('grado_id')->orderBy('nombre')->get();
        $grados = Grado::orderBy('orden')->get();

        return view('secretaria.asistencias.index', compact('asistencias', 'secciones', 'grados'));
    }

    /** Exporta a Excel los mismos registros que muestra el listado (con sus filtros). */
    public function excel(Request $request)
    {
        $registros = $this->consulta($request)->orderByDesc('fecha')->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Asistencias');

        $headers = ['Fecha', 'DNI', 'Alumno', 'Nivel', 'Grado', 'Sección', 'Estado', 'Hora ingreso', 'Hora salida', 'Justificación', 'Registrado por'];
        $ultima = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($headers));

        $sheet->setCellValue('A1', 'REPORTE DE ASISTENCIAS DE ALUMNOS - R.A.S');
        $sheet->mergeCells("A1:{$ultima}1");
        $sheet->setCellValue('A2', 'Generado: ' . now()->format('d/m/Y H:i') . ' | ' . $registros->count() . ' registro(s)');
        $sheet->mergeCells("A2:{$ultima}2");
        $sheet->fromArray($headers, null, 'A4');

        $fila = 5;
        foreach ($registros as $a) {
            $sheet->fromArray([
                optional($a->fecha ? \Illuminate\Support\Carbon::parse($a->fecha) : null)->format('d/m/Y'),
                $a->estudiante?->dni ?? '-',
                trim(($a->estudiante?->apellidos ?? '') . ' ' . ($a->estudiante?->nombres ?? '')),
                $a->seccion?->grado?->nivel ?? '-',
                $a->seccion?->grado?->nombre ?? '-',
                $a->seccion?->nombre ?? '-',
                $a->etiquetaDetallada(),
                $a->hora_ingreso ? substr($a->hora_ingreso, 0, 5) : '-',
                $a->hora_salida ? substr($a->hora_salida, 0, 5) : '-',
                match ($a->justificacion_estado) {
                    'aprobada'  => 'Justificada',
                    'pendiente' => 'Solicitud pendiente',
                    'rechazada' => 'Rechazada',
                    default     => ($a->justificada ? 'Justificada' : '-'),
                },
                $a->registradoPor?->name ?? '-',
            ], null, "A{$fila}");
            $fila++;
        }

        if ($registros->isEmpty()) {
            $sheet->setCellValue('A5', 'No hay registros de asistencia con los filtros seleccionados.');
            $sheet->mergeCells("A5:{$ultima}5");
        }

        $sheet->getStyle("A1:{$ultima}1")->applyFromArray([
            'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => 'FFFFFF']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0F1742']],
        ]);
        $sheet->getStyle("A4:{$ultima}4")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E83222']],
        ]);
        $sheet->setAutoFilter("A4:{$ultima}4");
        $sheet->freezePane('A5');
        foreach (range('A', $ultima) as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(
            fn () => $writer->save('php://output'),
            'ASISTENCIAS_ALUMNOS_' . now()->format('d-m-Y') . '.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }

    private function consulta(Request $request): Builder
    {
        $q = $request->input('q');
        $fecha = $request->input('fecha');
        $desde = $request->input('desde');
        $hasta = $request->input('hasta');
        $seccionId = $request->input('seccion_id');
        $gradoId = $request->input('grado_id');
        $estado = $request->input('estado');

        return Asistencia::with(['estudiante', 'seccion.grado', 'registradoPor'])
            ->when($fecha, fn ($query) => $query->whereDate('fecha', $fecha))
            ->when($desde, fn ($query) => $query->whereDate('fecha', '>=', $desde))
            ->when($hasta, fn ($query) => $query->whereDate('fecha', '<=', $hasta))
            ->when($seccionId, fn ($query) => $query->where('seccion_id', $seccionId))
            ->when($gradoId, fn ($query) => $query->whereHas('seccion', fn ($s) => $s->where('grado_id', $gradoId)))
            ->when($estado, function ($query) use ($estado) {
                match ($estado) {
                    'justificado' => $query->where(fn ($w) => $w->where('justificada', true)->orWhere('estado', 'justificado')),
                    'ausente'     => $query->whereIn('estado', ['ausente', 'falta'])->where('justificada', false),
                    'tarde'       => $query->whereIn('estado', ['tarde', 'tardanza']),
                    default       => $query->where('estado', $estado),
                };
            })
            ->when($q, function ($query) use ($q) {
                $query->whereHas('estudiante', function ($e) use ($q) {
                    $e->where('nombres', 'like', "%{$q}%")
                        ->orWhere('apellidos', 'like', "%{$q}%")
                        ->orWhere('dni', 'like', "%{$q}%");
                });
            });
    }
}
