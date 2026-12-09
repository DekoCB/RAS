<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Agregar cuenta | R.A.S</title>
    <link rel="icon" type="image/png" href="{{ url('images/favicon-ras.png') }}">
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 20px; font-family: 'Segoe UI', Arial, sans-serif; color: #e6e9f5;
            background: linear-gradient(115deg, rgba(8,13,43,.9), rgba(14,24,84,.7)), url('{{ url('images/aula-fondo.webp') }}') center / cover no-repeat, #0b1236; }
        .caja { width: 100%; max-width: 420px; background: rgba(11, 18, 54, .88); border: 1px solid rgba(255,255,255,.14); border-radius: 20px; padding: 28px; box-shadow: 0 30px 70px rgba(0,0,0,.5); }
        h1 { margin: 0 0 4px; font-size: 1.35rem; } p.sub { margin: 0 0 18px; color: #aab3e6; font-size: .9rem; }
        .lista { display: grid; gap: 8px; margin-bottom: 18px; }
        .cuenta { display: flex; align-items: center; gap: 10px; padding: 8px 10px; border-radius: 12px; background: rgba(255,255,255,.07); font-size: .88rem; }
        .cuenta small { color: #aab3e6; display: block; }
        label { display: block; margin: 12px 0 6px; font-size: .75rem; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; color: #aab3e6; }
        input { width: 100%; height: 48px; border-radius: 12px; border: 1.5px solid rgba(255,255,255,.18); background: rgba(8,13,43,.6); color: #fff; padding: 0 14px; font-size: 1rem; outline: none; }
        input:focus { border-color: #ff7b6b; }
        .acciones { display: flex; gap: 10px; margin-top: 20px; }
        button, .volver { flex: 1; height: 48px; border-radius: 12px; border: 0; font-weight: 800; font-size: .95rem; cursor: pointer; text-align: center; line-height: 48px; text-decoration: none; }
        button { background: linear-gradient(135deg, #ff5a46, #c42415); color: #fff; }
        .volver { background: rgba(255,255,255,.1); color: #e6e9f5; }
        .error { background: rgba(232,50,34,.2); border: 1px solid rgba(255,123,107,.6); color: #ffd1cb; border-radius: 12px; padding: 10px 14px; margin-bottom: 8px; font-size: .9rem; }
        .aviso { color: #ffd68a; font-size: .85rem; }
    </style>
</head>
<body>
    <div class="caja">
        <img src="{{ url('images/logo-ras.png') }}" alt="R.A.S" style="height:72px;display:block;margin:0 auto 10px;">
        <h1>Agregar otra cuenta</h1>
        <p class="sub">Inicia sesión con otro usuario sin cerrar el actual. Luego cambias entre ellos desde el menú de tu perfil.</p>

        <div class="lista">
            @foreach ($actuales as $u)
                <div class="cuenta">
                    @include('layouts.partials.avatar', ['usuario' => $u, 'size' => 30])
                    <div>{{ $u->name }}<small>{{ $u->roles->pluck('name')->implode(', ') }}{{ $loop->first ? ' · sesión actual' : '' }}</small></div>
                </div>
            @endforeach
        </div>

        @if ($lleno)
            <p class="aviso">Ya hay {{ \App\Support\CuentasSesion::MAXIMO }} cuentas abiertas. Cierra una para agregar otra.</p>
            <a class="volver" href="{{ route('dashboard') }}">Volver</a>
        @else
            @if ($errors->any())<div class="error">{{ $errors->first() }}</div>@endif
            <form method="POST" action="{{ route('cuentas.guardar') }}">
                @csrf
                <label for="dni">DNI o usuario</label>
                <input id="dni" name="dni" value="{{ old('dni') }}" required autofocus autocomplete="off">
                <label for="password">Contraseña</label>
                <input id="password" type="password" name="password" required autocomplete="off">
                <div class="acciones">
                    <a class="volver" href="{{ url()->previous() === url()->current() ? route('dashboard') : url()->previous() }}">Cancelar</a>
                    <button type="submit">Agregar</button>
                </div>
            </form>
        @endif
    </div>
</body>
</html>
