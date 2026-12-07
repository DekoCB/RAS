<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Support\CuentasSesion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/** Varias cuentas abiertas a la vez en el mismo navegador (para ver como un cambio de un rol llega a otro). */
class CuentasController extends Controller
{
    public function agregar(): View
    {
        return view('auth.agregar-cuenta', [
            'actuales' => CuentasSesion::otras(Auth::user())->prepend(Auth::user()),
            'lleno' => count(CuentasSesion::ids()) >= CuentasSesion::MAXIMO,
        ]);
    }

    public function guardar(LoginRequest $request): RedirectResponse
    {
        CuentasSesion::agregar(Auth::id());           // la cuenta actual se conserva
        $request->authenticate();                      // valida clave (con limite de intentos) y pasa a la nueva
        CuentasSesion::agregar(Auth::id());
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }

    public function cambiar(Request $request, User $user): RedirectResponse
    {
        abort_unless(CuentasSesion::contiene($user->id), 403, 'Esa cuenta no esta abierta en este equipo.');

        Auth::guard('web')->loginUsingId($user->id);
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }
}
