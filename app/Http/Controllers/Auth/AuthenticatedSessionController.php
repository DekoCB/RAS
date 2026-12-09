<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(Request $request): View
    {
        $request->session()->regenerateToken();

        // El login vive en la pantalla de la laptop de la portada: aqui se abre ya enfocada.
        $institucion = \App\Models\Institucion::first() ?? new \App\Models\Institucion(['nombre' => 'Real American School', 'sigla' => 'R.A.S']);

        return view('sitio.portada', ['forzarCase' => true] + app(\App\Http\Controllers\SitioWebController::class)->datosSitio());
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();
        $request->session()->put('mostrar_alertas', true);
        \App\Support\CuentasSesion::agregar(Auth::id());

        return redirect()->intended(route('dashboard', absolute: false));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        // Con varias cuentas abiertas, "cerrar sesion" cierra solo la actual y pasa a la siguiente.
        if (!$request->boolean('todas') && Auth::check()) {
            \App\Support\CuentasSesion::quitar(Auth::id());
            $siguiente = \App\Support\CuentasSesion::ids();
            if ($siguiente) {
                Auth::guard('web')->loginUsingId($siguiente[count($siguiente) - 1]);
                $request->session()->regenerate();

                return redirect()->route('dashboard');
            }
        }

        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
