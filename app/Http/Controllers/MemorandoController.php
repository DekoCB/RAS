<?php

namespace App\Http\Controllers;

use App\Models\Memorando;
use App\Models\User;
use App\Support\RolLayout;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Memorandos de la plana administrativa al personal (tambien al que no tiene usuario: se imprime). */
class MemorandoController extends Controller
{
    public const EMITEN = ['SuperAdmin', 'Director', 'Secretaria', 'Administracion', 'Promotora'];

    /** Todo el personal: fichas activas y usuarios del colegio sin ficha. Clave d:id o u:id. */
    private function personal()
    {
        $fichas = DB::table('docentes')->where('estado', 'activo')->get(['id', 'user_id', 'nombres', 'apellidos', 'tipo_personal'])
            ->map(fn ($d) => ['clave' => 'd:' . $d->id, 'user_id' => $d->user_id, 'nombre' => trim($d->apellidos . ' ' . $d->nombres), 'grupo' => $d->tipo_personal ?: 'Docente']);
        $conFicha = $fichas->pluck('user_id')->filter();
        $otros = User::with('roles')->get()->filter(fn ($u) => $u->esPersonal() && ! $conFicha->contains($u->id))
            ->map(fn ($u) => ['clave' => 'u:' . $u->id, 'user_id' => $u->id, 'nombre' => $u->name, 'grupo' => $u->getRoleNames()->first()]);

        return $fichas->concat($otros)->sortBy(fn ($p) => $p['grupo'] . ' ' . $p['nombre'])->values();
    }

    public function index(Request $request)
    {
        $user = $request->user();
        abort_unless($user->esPersonal(), 403);
        $emite = $user->hasAnyRole(self::EMITEN);

        return view('memorandos.index', [
            'emite' => $emite,
            'memorandos' => Memorando::with(['destinatarios', 'creador'])
                ->when(! $emite, fn ($q) => $q->whereHas('destinatarios', fn ($d) => $d->where('user_id', $user->id)))
                ->latest('id')->paginate(20),
            'personal' => $emite ? $this->personal()->groupBy('grupo') : collect(),
            'perfil' => RolLayout::para($user),
        ]);
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->hasAnyRole(self::EMITEN), 403);
        $data = $request->validate([
            'asunto' => ['required', 'string', 'max:200'],
            'cuerpo' => ['required', 'string', 'max:5000'],
            'destinatarios' => ['required', 'array'],
        ], ['destinatarios.required' => 'Elige al menos un destinatario.']);
        $elegidos = $this->personal()->whereIn('clave', $data['destinatarios']);
        abort_if($elegidos->isEmpty(), 422);

        DB::transaction(function () use ($data, $elegidos, $request) {
            $anio = now('America/Lima')->year;
            $numero = sprintf('N° %03d-%d', Memorando::whereYear('created_at', $anio)->lockForUpdate()->count() + 1, $anio);
            $memo = Memorando::create(['numero' => $numero, 'asunto' => $data['asunto'], 'cuerpo' => $data['cuerpo'], 'creado_por' => $request->user()->id]);
            $memo->destinatarios()->createMany($elegidos->map(fn ($p) => ['user_id' => $p['user_id'], 'nombre' => $p['nombre']])->values()->all());
        });

        return back()->with('status', 'Memorando enviado.');
    }

    public function show(Request $request, Memorando $memorando)
    {
        $user = $request->user();
        $mio = $memorando->destinatarios()->where('user_id', $user->id)->exists();
        abort_unless($mio || $user->hasAnyRole(self::EMITEN), 403);
        if ($mio) {
            $memorando->destinatarios()->where('user_id', $user->id)->whereNull('leido_at')->update(['leido_at' => now()]);
        }

        return view('memorandos.show', ['memo' => $memorando->load(['destinatarios', 'creador']), 'emite' => $user->hasAnyRole(self::EMITEN)]);
    }
}
