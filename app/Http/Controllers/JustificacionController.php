<?php

namespace App\Http\Controllers;

use App\Models\Asistencia;
use App\Support\AlcanceDocente;
use App\Support\RolLayout;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Revision de justificaciones de inasistencias y tardanzas solicitadas por los
 * estudiantes. Docentes: solo sus secciones. Auxiliar/Secretaria/Director/Admin: todas.
 */
class JustificacionController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $estado = $request->input('estado', 'pendiente');

        $query = Asistencia::with(['estudiante', 'seccion.grado'])
            ->whereNotNull('justificacion_estado')
            ->when(in_array($estado, ['pendiente', 'aprobada', 'rechazada'], true), fn ($q) => $q->where('justificacion_estado', $estado))
            ->when(!$user->hasAnyRole(['SuperAdmin', 'Director', 'Secretaria', 'Auxiliar']),
                fn ($q) => $q->where(fn ($w) => $w->whereIn('seccion_id', AlcanceDocente::seccionIds($user))->orWhere('justificacion_destinatario_id', $user->id)))
            ->orderByDesc('justificacion_solicitada_at');

        $justificaciones = $query->paginate(15)->withQueryString();

        $pendientes = Asistencia::where('justificacion_estado', 'pendiente')
            ->when(!$user->hasAnyRole(['SuperAdmin', 'Director', 'Secretaria', 'Auxiliar']),
                fn ($q) => $q->where(fn ($w) => $w->whereIn('seccion_id', AlcanceDocente::seccionIds($user))->orWhere('justificacion_destinatario_id', $user->id)))
            ->count();

        return view('justificaciones.index', [
            'justificaciones' => $justificaciones,
            'estado'          => $estado,
            'pendientes'      => $pendientes,
            'perfil'          => RolLayout::para($user),
        ]);
    }

    public function resolver(Request $request, Asistencia $asistencia)
    {
        $user = $request->user();
        if (!$user->hasAnyRole(['SuperAdmin', 'Director', 'Secretaria', 'Auxiliar']) && $asistencia->justificacion_destinatario_id !== $user->id) {
            AlcanceDocente::autorizarSeccion($user, $asistencia->seccion_id);
        }

        $data = $request->validate([
            'decision'  => ['required', 'in:aprobada,rechazada'],
            'respuesta' => ['nullable', 'string', 'max:500', 'required_if:decision,rechazada'],
        ], ['respuesta.required_if' => 'Indica el motivo del rechazo.']);

        $asistencia->update([
            'justificacion_estado'      => $data['decision'],
            'justificada'               => $data['decision'] === 'aprobada',
            'justificacion_respuesta'   => $data['respuesta'] ?? null,
            'justificacion_resuelta_por' => $user->id,
            'justificacion_resuelta_at' => now(),
        ]);

        return back()->with('status', $data['decision'] === 'aprobada' ? 'Justificación aprobada.' : 'Justificación rechazada.');
    }

    /** Marca directamente una falta o tardanza como justificada (sin solicitud previa). */
    public function marcar(Request $request, Asistencia $asistencia)
    {
        $user = $request->user();
        if (!$user->hasAnyRole(['SuperAdmin', 'Director', 'Secretaria', 'Auxiliar'])) {
            AlcanceDocente::autorizarSeccion($user, $asistencia->seccion_id);
        }

        $justificada = $request->boolean('justificada');
        abort_unless(in_array($asistencia->estadoNormalizado(), ['ausente', 'tarde'], true), 422);

        $asistencia->update([
            'justificada'                => $justificada,
            'justificacion_estado'       => $justificada ? 'aprobada' : null,
            'justificacion_resuelta_por' => $justificada ? $user->id : null,
            'justificacion_resuelta_at'  => $justificada ? now() : null,
            'justificacion_motivo'       => $justificada ? ($asistencia->justificacion_motivo ?: 'Justificada por el personal del colegio.') : $asistencia->justificacion_motivo,
        ]);

        return back()->with('status', $justificada ? 'Marcada como justificada.' : 'Justificación retirada.');
    }

    public function archivo(Asistencia $asistencia)
    {
        abort_unless($asistencia->justificacion_archivo && Storage::disk('public')->exists($asistencia->justificacion_archivo), 404);

        return response()->file(Storage::disk('public')->path($asistencia->justificacion_archivo));
    }
}
