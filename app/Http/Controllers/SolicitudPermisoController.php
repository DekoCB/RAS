<?php

namespace App\Http\Controllers;

use App\Models\SolicitudPermiso;
use App\Support\Imagen;
use App\Support\RolLayout;
use Illuminate\Http\Request;

/** Permisos de los docentes: el docente lo pide y direccion lo aprueba o rechaza. */
class SolicitudPermisoController extends Controller
{
    private const RESUELVEN = ['SuperAdmin', 'Director'];

    public function index(Request $request)
    {
        $user = $request->user();
        $resuelve = $user->hasAnyRole(self::RESUELVEN);
        abort_unless($resuelve || $user->hasRole('Docente'), 403);

        return view('solicitudes.index', [
            'solicitudes' => SolicitudPermiso::with(['solicitante', 'resueltoPor'])
                ->when(! $resuelve, fn ($q) => $q->where('user_id', $user->id))
                ->orderByRaw("CASE WHEN estado = 'pendiente' THEN 0 ELSE 1 END")->latest()->paginate(20),
            'resuelve' => $resuelve,
            'puedePedir' => $user->hasRole('Docente'),
            'perfil' => RolLayout::para($user),
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        abort_unless($user->hasRole('Docente'), 403);
        $data = $request->validate([
            'desde' => ['required', 'date'],
            'hasta' => ['required', 'date', 'after_or_equal:desde'],
            'motivo' => ['required', 'string', 'max:150'],
            'detalle' => ['nullable', 'string', 'max:2000'],
            'adjunto' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:8192'],
        ], [
            'hasta.after_or_equal' => 'La fecha "hasta" no puede ser anterior a "desde".',
            'adjunto.mimes' => 'El adjunto debe ser una imagen o un PDF.',
            'adjunto.max' => 'El adjunto puede pesar hasta 8 MB.',
        ]);

        if ($archivo = $request->file('adjunto')) {
            $data['adjunto'] = $archivo->getMimeType() === 'application/pdf'
                ? $archivo->store('permisos', 'local')
                : Imagen::guardar($archivo, 'permisos');
        }
        SolicitudPermiso::create($data + ['user_id' => $user->id]);

        return back()->with('status', 'Permiso solicitado. Verás aquí la respuesta de dirección.');
    }

    public function resolver(Request $request, SolicitudPermiso $solicitud)
    {
        abort_unless($request->user()->hasAnyRole(self::RESUELVEN), 403);
        $data = $request->validate(['estado' => ['required', 'in:aprobado,rechazado'], 'respuesta' => ['nullable', 'string', 'max:500']]);
        $solicitud->update($data + ['resuelto_por' => $request->user()->id, 'resuelto_at' => now()]);

        return back()->with('status', $data['estado'] === 'aprobado' ? 'Permiso aprobado.' : 'Permiso rechazado.');
    }

    public function destroy(Request $request, SolicitudPermiso $solicitud)
    {
        abort_unless((int) $solicitud->user_id === (int) $request->user()->id && $solicitud->estado === 'pendiente', 403);
        Imagen::borrar($solicitud->adjunto);
        $solicitud->delete();

        return back()->with('status', 'Solicitud anulada.');
    }

    public function adjunto(Request $request, SolicitudPermiso $solicitud)
    {
        abort_unless((int) $solicitud->user_id === (int) $request->user()->id || $request->user()->hasAnyRole(self::RESUELVEN), 403);

        return Imagen::responder($solicitud->adjunto);
    }
}
