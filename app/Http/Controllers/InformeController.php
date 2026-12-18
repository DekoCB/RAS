<?php

namespace App\Http\Controllers;

use App\Models\Informe;
use App\Models\InformeSolicitud;
use App\Models\User;
use App\Support\RolLayout;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Informes y documentos mensuales de los docentes para direccion y plana directiva. */
class InformeController extends Controller
{
    public const REVISAN = ['SuperAdmin', 'Director', 'Promotora', 'CoordinadorGeneral', 'CoordinadorAcademico'];

    public function index(Request $request)
    {
        $user = $request->user();
        $revisa = $user->hasAnyRole(self::REVISAN);
        abort_unless($revisa || $user->hasRole('Docente'), 403);
        $mes = preg_match('/^\d{4}-\d{2}$/', (string) $request->input('mes')) ? $request->input('mes') : null;

        return view('informes.index', [
            'revisa' => $revisa,
            'sube' => $user->hasRole('Docente'),
            'mes' => $mes,
            'informes' => Informe::with(['autor', 'solicitud'])->when(! $revisa, fn ($q) => $q->where('user_id', $user->id))
                ->when($mes, fn ($q) => $q->where('mes', $mes))->latest('id')->paginate(25)->withQueryString(),
            'solicitudes' => InformeSolicitud::with('informes')->latest('fecha_limite')->take(12)->get(),
            'docentes' => $revisa ? User::role('Docente')->orderBy('name')->get(['id', 'name']) : collect(),
            'perfil' => RolLayout::para($user),
        ]);
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->hasRole('Docente'), 403);
        $data = $request->validate([
            'titulo' => ['required', 'string', 'max:150'],
            'mes' => ['required', 'date_format:Y-m'],
            'solicitud_id' => ['nullable', 'exists:informe_solicitudes,id'],
            'archivo' => ['required', 'file', 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png', 'max:15360'],
        ], ['archivo.required' => 'Elige el archivo.', 'archivo.mimes' => 'Se aceptan PDF, Word, Excel, PowerPoint o imágenes.', 'archivo.max' => 'El archivo puede pesar hasta 15 MB.']);
        $archivo = $request->file('archivo');
        Informe::create(['nombre_original' => mb_substr($archivo->getClientOriginalName(), -200), 'archivo' => $archivo->store('informes', 'local'), 'user_id' => $request->user()->id] + $data);

        return back()->with('status', 'Documento enviado a dirección.');
    }

    public function solicitar(Request $request)
    {
        abort_unless($request->user()->hasAnyRole(self::REVISAN), 403);
        $data = $request->validate(['titulo' => ['required', 'string', 'max:150'], 'fecha_limite' => ['required', 'date']]);
        InformeSolicitud::create($data + ['creado_por' => $request->user()->id]);

        return back()->with('status', 'Documento solicitado a los docentes.');
    }

    public function revisar(Request $request, Informe $informe)
    {
        abort_unless($request->user()->hasAnyRole(self::REVISAN), 403);
        $data = $request->validate(['estado' => ['required', 'in:recibido,observado'], 'observacion' => ['nullable', 'string', 'max:500']]);
        $informe->update($data + ['revisado_por' => $request->user()->id]);

        return back()->with('status', 'Documento actualizado.');
    }

    public function descargar(Request $request, Informe $informe)
    {
        abort_unless((int) $informe->user_id === (int) $request->user()->id || $request->user()->hasAnyRole(self::REVISAN), 403);
        abort_unless(Storage::disk('local')->exists($informe->archivo), 404);

        return Storage::disk('local')->download($informe->archivo, $informe->nombre_original);
    }

    public function destroy(Request $request, Informe $informe)
    {
        abort_unless((int) $informe->user_id === (int) $request->user()->id && $informe->estado !== 'recibido', 403);
        Storage::disk('local')->delete($informe->archivo);
        $informe->delete();

        return back()->with('status', 'Documento eliminado.');
    }
}
