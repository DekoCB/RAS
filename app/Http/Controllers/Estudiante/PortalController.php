<?php

namespace App\Http\Controllers\Estudiante;

use App\Http\Controllers\Controller;
use App\Models\Asistencia;
use App\Models\Citacion;
use App\Models\Comunicado;
use App\Models\Deuda;
use App\Models\Estudiante;
use App\Models\Incidencia;
use App\Models\SedeDocumento;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/** Modulos del portal del estudiante: agenda, comunicados, incidencias, citaciones, reglamento y justificaciones. */
class PortalController extends Controller
{
    private function estudiante(Request $request): ?Estudiante
    {
        return Estudiante::where('user_id', $request->user()->id)->first();
    }

    // ── Agenda (calendario mensual) ─────────────────────────────────────────

    public function agenda(Request $request)
    {
        $mes = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $request->input('mes'))
            ? Carbon::createFromFormat('Y-m-d', $request->input('mes') . '-01')->startOfDay()
            : Carbon::today()->startOfMonth();

        $inicio = $mes->copy()->startOfMonth();
        $fin = $mes->copy()->endOfMonth();
        $estudiante = $this->estudiante($request);

        // eventos[Y-m-d] = lista de ['titulo','tipo','color','detalle']
        $eventos = [];
        $agregar = function (string $fecha, array $e) use (&$eventos) {
            $eventos[$fecha][] = $e;
        };

        $comunicados = Comunicado::visiblesPara('estudiantes')
            ->whereNotNull('fecha_evento')
            ->whereDate('fecha_evento', '<=', $fin)
            ->where(function ($q) use ($inicio) {
                $q->whereDate('fecha_evento', '>=', $inicio)->orWhereDate('fecha_fin', '>=', $inicio);
            })
            ->get();

        foreach ($comunicados as $c) {
            $desde = $c->fecha_evento->copy();
            $hasta = ($c->fecha_fin ?? $c->fecha_evento)->copy();
            for ($d = $desde; $d->lte($hasta); $d->addDay()) {
                if ($d->between($inicio, $fin)) {
                    $agregar($d->toDateString(), [
                        'titulo'  => $c->titulo,
                        'tipo'    => $c->etiquetaTipo(),
                        'color'   => $c->colorTipo(),
                        'detalle' => $c->contenido,
                    ]);
                }
            }
        }

        if ($estudiante) {
            $citas = Citacion::with('docente')->where('estudiante_id', $estudiante->id)
                ->whereBetween('fecha', [$inicio->toDateString(), $fin->toDateString()])
                ->whereNotIn('estado', ['cancelada'])->get();
            foreach ($citas as $c) {
                $agregar($c->fecha->toDateString(), [
                    'titulo'  => 'Citación: ' . $c->motivo . ' (' . substr((string) $c->hora, 0, 5) . ')',
                    'tipo'    => 'Citación',
                    'color'   => '#1d2a7a',
                    'detalle' => $c->docente ? 'Con ' . $c->docente->name : null,
                ]);
            }

            $deudas = Deuda::with('concepto')
                ->whereHas('matricula', fn ($q) => $q->where('estudiante_id', $estudiante->id))
                ->whereIn('estado', ['pendiente', 'parcial'])
                ->whereBetween('fecha_vencimiento', [$inicio->toDateString(), $fin->toDateString()])
                ->get();
            foreach ($deudas as $d) {
                $agregar(Carbon::parse($d->fecha_vencimiento)->toDateString(), [
                    'titulo'  => 'Vence: ' . ($d->concepto?->nombre ?? 'Pago') . ' S/ ' . number_format($d->saldo, 2),
                    'tipo'    => 'Pago',
                    'color'   => '#e83222',
                    'detalle' => null,
                ]);
            }
        }

        // Proximos eventos (lista lateral)
        $proximos = Comunicado::visiblesPara('estudiantes')
            ->whereNotNull('fecha_evento')
            ->whereDate('fecha_evento', '>=', Carbon::today())
            ->orderBy('fecha_evento')
            ->limit(8)
            ->get();

        return view('estudiante.agenda', compact('mes', 'inicio', 'fin', 'eventos', 'proximos'));
    }

    // ── Comunicados ────────────────────────────────────────────────────────

    public function comunicados()
    {
        $comunicados = Comunicado::visiblesPara('estudiantes')
            ->orderByRaw('importante DESC')
            ->orderByDesc('created_at')
            ->paginate(12);

        return view('estudiante.comunicados', compact('comunicados'));
    }

    // ── Incidencias ────────────────────────────────────────────────────────

    public function incidencias(Request $request)
    {
        $estudiante = $this->estudiante($request);

        $incidencias = $estudiante
            ? Incidencia::with(['curso', 'reportadoPor', 'seccion.grado'])
                ->where('estudiante_id', $estudiante->id)
                ->orderByDesc('fecha_reporte')
                ->paginate(10)
            : collect();

        return view('estudiante.incidencias', compact('estudiante', 'incidencias'));
    }

    // ── Reglamento ─────────────────────────────────────────────────────────

    public function reglamento(Request $request)
    {
        $estudiante = $this->estudiante($request);
        $matricula = $estudiante?->matriculas()->with('grado')->latest()->first();
        $nivel = $matricula?->grado?->nivel;

        $documentos = SedeDocumento::with('sede')
            ->where('publicado', true)
            ->whereIn('tipo', ['reglamento_interno', 'informativo', 'utiles', 'informacion_general'])
            ->when($nivel, fn ($q) => $q->where(fn ($w) => $w->whereNull('nivel')->orWhere('nivel', '')->orWhere('nivel', $nivel)))
            ->orderBy('tipo')
            ->orderByDesc('anio')
            ->get()
            ->map(function ($d) {
                $d->url_publica = Storage::disk('public')->url($d->archivo);

                return $d;
            });

        return view('estudiante.reglamento', [
            'documentos' => $documentos,
            'tipos'      => SedeDocumento::TIPOS,
            'institucion' => \App\Models\Institucion::first(),
        ]);
    }

    // ── Citaciones ─────────────────────────────────────────────────────────

    public function citaciones(Request $request)
    {
        $estudiante = $this->estudiante($request);

        $citaciones = $estudiante
            ? Citacion::with(['docente', 'seccion.grado'])
                ->where('estudiante_id', $estudiante->id)
                ->orderByRaw("FIELD(estado, 'pendiente', 'confirmada', 'realizada', 'no_asistio', 'cancelada')")
                ->orderByDesc('fecha')
                ->get()
            : collect();

        return view('estudiante.citaciones', compact('estudiante', 'citaciones'));
    }

    public function confirmarCitacion(Request $request, Citacion $citacion)
    {
        $estudiante = $this->estudiante($request);
        abort_unless($estudiante && $citacion->estudiante_id === $estudiante->id, 403);

        if ($citacion->estado === 'pendiente') {
            $citacion->update(['estado' => 'confirmada', 'confirmada_at' => now()]);
        }

        return back()->with('status', 'Confirmaste que estás enterado de la citación.');
    }

    // ── Justificacion de asistencias ───────────────────────────────────────

    public function justificar(Request $request, Asistencia $asistencia)
    {
        $estudiante = $this->estudiante($request);
        abort_unless($estudiante && $asistencia->estudiante_id === $estudiante->id, 403);

        if (!$asistencia->puedeJustificar()) {
            return back()->withErrors(['justificacion' => 'Esta asistencia no se puede justificar o ya tiene una solicitud pendiente.']);
        }

        $data = $request->validate([
            'justificacion_motivo' => ['required', 'string', 'min:10', 'max:1000'],
            'justificacion_archivo' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
            'justificacion_destinatario_id' => ['nullable', \Illuminate\Validation\Rule::in(\App\Services\Justificaciones::destinatarios($asistencia->seccion)->pluck('id')->all())],
        ], [
            'justificacion_motivo.required' => 'Cuéntanos el motivo de la ' . ($asistencia->estadoNormalizado() === 'tarde' ? 'tardanza' : 'inasistencia') . '.',
            'justificacion_motivo.min' => 'El motivo debe tener al menos 10 caracteres.',
        ]);

        $asistencia->update([
            'justificacion_motivo'        => $data['justificacion_motivo'],
            'justificacion_estado'        => 'pendiente',
            'justificacion_archivo'       => $request->hasFile('justificacion_archivo')
                ? $request->file('justificacion_archivo')->store('justificaciones', 'public')
                : $asistencia->justificacion_archivo,
            'justificacion_solicitada_at' => now(),
            'justificacion_destinatario_id' => $data['justificacion_destinatario_id'] ?? null,
            'justificacion_respuesta'     => null,
        ]);

        return back()->with('status', 'Tu justificación fue enviada. Será revisada por la persona a quien la dirigiste o por el personal del colegio.');
    }
}
