@extends('layouts.mantis')

@section('title', 'Mi perfil | R.A.S')
@section('page-title', 'Mi perfil')
@section('body-class', $perfil['body'])

@push('styles')
    <link rel="stylesheet" href="{{ url($perfil['css']) }}">
    <style>
        .pf-hero {
            border-radius: 18px;
            padding: 28px 30px;
            color: #fff;
            display: flex;
            align-items: center;
            gap: 22px;
            background: linear-gradient(135deg, #0f1742 0%, #1d2a7a 70%, #e83222 160%);
            box-shadow: 0 14px 34px rgba(15, 23, 66, .22);
            flex-wrap: wrap;
        }
        .pf-avatar {
            width: 92px; height: 92px; border-radius: 50%;
            background: #fff; color: #0f1742;
            display: grid; place-items: center;
            font-size: 2.3rem; font-weight: 800;
            border: 4px solid #e83222;
            overflow: hidden; flex: 0 0 92px;
        }
        .pf-avatar img { width: 100%; height: 100%; object-fit: cover; }
        .pf-hero h2 { margin: 0; color: #fff; font-size: 1.55rem; font-weight: 700; }
        .pf-role {
            display: inline-flex; align-items: center; gap: 6px;
            margin-top: 8px; padding: 4px 12px; border-radius: 999px;
            background: rgba(255,255,255,.14); border: 1px solid rgba(255,255,255,.28);
            font-size: .8rem; font-weight: 600; letter-spacing: .04em;
        }
        .pf-foto-form { display: inline-flex; gap: 8px; margin: 12px 8px 0 0; flex-wrap: wrap; }
        .pf-foto-btn { display: inline-block; cursor: pointer; border: 1px solid rgba(255,255,255,.4); background: rgba(255,255,255,.12); color: #fff; padding: 6px 14px; border-radius: 999px; font-size: .8rem; font-weight: 600; transition: background .2s; }
        .pf-foto-btn:hover { background: rgba(255,255,255,.24); color: #fff; }
        .pf-foto-btn--ok { background: #e83222; border-color: #e83222; }
        .pf-foto-btn--ok:hover { background: #c42415; }
        .pf-foto-btn--link { border-color: transparent; background: transparent; text-decoration: underline; padding-left: 4px; }
        .pf-card {
            border: 1px solid #e3e6f3; border-radius: 16px; background: #fff;
            box-shadow: 0 8px 24px rgba(15, 23, 66, .06);
        }
        .pf-card__head { padding: 18px 22px 0; }
        .pf-card__head h5 { margin: 0; font-size: 1.05rem; font-weight: 700; color: #0f1742; display: flex; align-items: center; gap: 8px; }
        .pf-card__head small { color: #64748b; }
        .pf-card__body { padding: 18px 22px 22px; }
        .pf-field { display: grid; gap: 4px; padding: 12px 14px; border-radius: 12px; background: #f6f7fc; border: 1px solid #e8eaf5; }
        .pf-field label { font-size: .7rem; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: #6b7194; margin: 0; display: flex; align-items: center; gap: 6px; }
        .pf-field span { font-weight: 600; color: #161a33; word-break: break-word; }
        .pf-lock { display: flex; gap: 10px; align-items: flex-start; margin-top: 16px; padding: 12px 14px; border-radius: 12px; background: #fdecea; color: #8d1f14; font-size: .88rem; }
        .pf-lock i { width: 18px; height: 18px; flex: 0 0 18px; margin-top: 1px; }
        .pf-pass { position: relative; }
        .pf-pass .form-control { padding-right: 3rem; }
        .pf-pass button { position: absolute; top: 50%; right: .8rem; transform: translateY(-50%); border: 0; background: transparent; color: #64748b; padding: 0; cursor: pointer; }
        .pf-pass button i { width: 18px; height: 18px; }
        .pf-meter { height: 6px; border-radius: 999px; background: #e8eaf5; overflow: hidden; margin-top: 8px; }
        .pf-meter span { display: block; height: 100%; width: 0; transition: width .25s, background .25s; }
        .pf-meter-txt { font-size: .78rem; color: #64748b; margin-top: 4px; }
        .pf-tips { margin: 0; padding-left: 18px; color: #64748b; font-size: .84rem; display: grid; gap: 3px; }
        .pf-btn { background: #0f1742; color: #fff; border: 0; border-radius: 10px; padding: 10px 22px; font-weight: 600; }
        .pf-btn:hover { background: #1d2a7a; color: #fff; }
    </style>
@endpush

@if ($perfil['sidebar'])
    @section('sidebar')
        @include($perfil['sidebar'])
    @endsection
@endif

@section('content')
    @php
        $inicial = strtoupper(mb_substr($user->name ?? 'U', 0, 1));
    @endphp

    <div class="pf-hero mb-4">
        <div class="pf-avatar" id="pfAvatar">
            @if ($user->avatar_path)
                <img src="{{ url('storage/' . ltrim($user->avatar_path, '/')) }}" alt="{{ $user->name }}" id="pfAvatarImg">
            @else
                <span id="pfAvatarInicial">{{ $inicial }}</span>
            @endif
        </div>
        <div>
            <h2>{{ $user->name }}</h2>
            <span class="pf-role"><i data-feather="shield" style="width:14px;height:14px;"></i> {{ $perfil['rol'] }}</span>
            <form method="POST" action="{{ route('perfil.foto') }}" enctype="multipart/form-data" class="pf-foto-form" id="pfFotoForm">
                @csrf
                <input type="file" name="foto" id="pfFoto" accept="image/png,image/jpeg,image/webp" hidden>
                <label for="pfFoto" class="pf-foto-btn" id="pfElegir">Cambiar foto</label>
                <button type="submit" class="pf-foto-btn pf-foto-btn--ok" id="pfGuardar" hidden>Guardar foto</button>
                <button type="button" class="pf-foto-btn" id="pfCancelar" hidden>Cancelar</button>
            </form>
            @if ($user->avatar_path)
                <form method="POST" action="{{ route('perfil.foto.quitar') }}" class="d-inline" onsubmit="return confirm('¿Quitar tu foto de perfil?')">
                    @csrf @method('DELETE')
                    <button class="pf-foto-btn pf-foto-btn--link" id="pfQuitar">Quitar foto</button>
                </form>
            @endif
        </div>
    </div>
    @error('foto')<div class="alert alert-danger">{{ $message }}</div>@enderror
    @if ($user->esPersonal())
        <div class="card mb-3"><div class="card-body">
            <h5 class="mb-1">Mi cumpleaños</h5>
            <p class="text-muted mb-2">El día de tu cumpleaños se avisará a los docentes y administrativos.</p>
            @if (session('status') === 'cumple-guardado')<div class="alert alert-success py-2">Tu cumpleaños se guardó.</div>@endif
            @error('fecha_nacimiento')<div class="alert alert-danger py-2">{{ $message }}</div>@enderror
            <form method="POST" action="{{ route('perfil.cumpleanos') }}" class="d-flex flex-wrap gap-2 align-items-end">
                @csrf
                <label class="fw-semibold small">Fecha de nacimiento<input type="date" name="fecha_nacimiento" class="form-control" value="{{ old('fecha_nacimiento', $nacimiento) }}" required></label>
                <button type="submit" class="btn btn-primary">Guardar</button>
            </form>
        </div></div>
    @endif
    @if (session('status') === 'foto-updated')<div class="alert alert-success">Tu foto se actualizó.</div>@endif
    @if (session('status') === 'foto-removed')<div class="alert alert-success">Quitaste tu foto de perfil.</div>@endif
    <script>
        (function () {
            var inp = document.getElementById('pfFoto'), av = document.getElementById('pfAvatar');
            var elegir = document.getElementById('pfElegir'), ok = document.getElementById('pfGuardar'), no = document.getElementById('pfCancelar');
            var original = av.innerHTML;
            inp.addEventListener('change', function () {
                var f = inp.files[0];
                if (!f) return;
                av.innerHTML = '<img src="' + URL.createObjectURL(f) + '" alt="">';
                elegir.hidden = true; ok.hidden = false; no.hidden = false;
            });
            no.addEventListener('click', function () {
                inp.value = ''; av.innerHTML = original;
                elegir.hidden = false; ok.hidden = true; no.hidden = true;
            });
        })();
    </script>

    @if (session('status') === 'password-updated')
        <div class="alert alert-success">Tu contraseña se actualizó correctamente.</div>
    @endif

    <div class="row g-4">
        <div class="col-xl-5">
            <div class="pf-card h-100">
                <div class="pf-card__head">
                    <h5><i data-feather="user" style="width:18px;height:18px;"></i> Mis datos</h5>
                    <small>Información de tu cuenta en el sistema.</small>
                </div>
                <div class="pf-card__body">
                    <div class="d-grid gap-2">
                        <div class="pf-field"><label><i data-feather="user" style="width:12px;height:12px;"></i> Nombre</label><span>{{ $user->name }}</span></div>
                        <div class="pf-field"><label><i data-feather="mail" style="width:12px;height:12px;"></i> Correo</label><span>{{ $user->email }}</span></div>
                        <div class="pf-field"><label><i data-feather="hash" style="width:12px;height:12px;"></i> Usuario / DNI</label><span>{{ $user->dni ?: '—' }}</span></div>
                        <div class="pf-field"><label><i data-feather="briefcase" style="width:12px;height:12px;"></i> Rol</label><span>{{ $perfil['rol'] }}</span></div>
                    </div>
                    <div class="pf-lock">
                        <i data-feather="lock"></i>
                        <div>Tu nombre y correo los administra la institución y no se pueden editar aquí. Si hay un error, avisa al Administrador.</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-7">
            <div class="pf-card h-100">
                <div class="pf-card__head">
                    <h5><i data-feather="key" style="width:18px;height:18px;"></i> Cambiar contraseña</h5>
                    <p class="small text-muted mb-2">El administrador del sistema puede ver esta contraseña. No uses la de tu correo o banco.</p>
                    <small>Es lo único que puedes modificar de tu perfil.</small>
                </div>
                <div class="pf-card__body">
                    <form method="POST" action="{{ route('password.update') }}" autocomplete="off">
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label class="form-label fw-semibold" for="pfActual">Contraseña actual</label>
                            <div class="pf-pass">
                                <input id="pfActual" type="password" name="current_password" class="form-control @if ($errors->updatePassword->has('current_password')) is-invalid @endif" required autocomplete="current-password">
                                <button type="button" data-toggle-pass="pfActual" aria-label="Mostrar contraseña"><i data-feather="eye"></i></button>
                            </div>
                            @if ($errors->updatePassword->has('current_password'))
                                <div class="text-danger small mt-1">{{ $errors->updatePassword->first('current_password') }}</div>
                            @endif
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold" for="pfNueva">Nueva contraseña</label>
                            <div class="pf-pass">
                                <input id="pfNueva" type="password" name="password" class="form-control @if ($errors->updatePassword->has('password')) is-invalid @endif" required minlength="8" autocomplete="new-password">
                                <button type="button" data-toggle-pass="pfNueva" aria-label="Mostrar contraseña"><i data-feather="eye"></i></button>
                            </div>
                            <div class="pf-meter"><span id="pfMeter"></span></div>
                            <div class="pf-meter-txt" id="pfMeterTxt">Escribe una contraseña de al menos 8 caracteres.</div>
                            @if ($errors->updatePassword->has('password'))
                                <div class="text-danger small mt-1">{{ $errors->updatePassword->first('password') }}</div>
                            @endif
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold" for="pfConfirmar">Confirmar nueva contraseña</label>
                            <div class="pf-pass">
                                <input id="pfConfirmar" type="password" name="password_confirmation" class="form-control" required autocomplete="new-password">
                                <button type="button" data-toggle-pass="pfConfirmar" aria-label="Mostrar contraseña"><i data-feather="eye"></i></button>
                            </div>
                            <div class="small mt-1" id="pfMatch"></div>
                        </div>

                        <ul class="pf-tips mb-4">
                            <li>Usa al menos 8 caracteres, con letras y números.</li>
                            <li>No uses tu DNI ni tu nombre.</li>
                        </ul>

                        <button type="submit" class="pf-btn"><i data-feather="check" style="width:16px;height:16px;"></i> Guardar contraseña</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-toggle-pass]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var input = document.getElementById(btn.dataset.togglePass);
            input.type = input.type === 'password' ? 'text' : 'password';
        });
    });

    var nueva = document.getElementById('pfNueva'), conf = document.getElementById('pfConfirmar');
    var meter = document.getElementById('pfMeter'), txt = document.getElementById('pfMeterTxt'), match = document.getElementById('pfMatch');
    function evaluar() {
        var v = nueva.value, puntos = 0;
        if (v.length >= 8) puntos++;
        if (/[a-z]/.test(v) && /[A-Z]/.test(v)) puntos++;
        if (/\d/.test(v)) puntos++;
        if (/[^A-Za-z0-9]/.test(v) || v.length >= 12) puntos++;
        var colores = ['#e83222', '#e83222', '#f59e0b', '#16a34a', '#15803d'];
        var etiquetas = ['Muy débil', 'Débil', 'Aceptable', 'Buena', 'Excelente'];
        if (!v) { meter.style.width = '0'; txt.textContent = 'Escribe una contraseña de al menos 8 caracteres.'; return; }
        meter.style.width = (puntos * 25) + '%';
        meter.style.background = colores[puntos];
        txt.textContent = 'Seguridad: ' + etiquetas[puntos];
    }
    function comparar() {
        if (!conf.value) { match.textContent = ''; return; }
        var ok = conf.value === nueva.value;
        match.textContent = ok ? 'Las contraseñas coinciden.' : 'Las contraseñas no coinciden.';
        match.style.color = ok ? '#15803d' : '#e83222';
    }
    nueva.addEventListener('input', function () { evaluar(); comparar(); });
    conf.addEventListener('input', comparar);
    if (window.feather) feather.replace();
});
</script>
@endpush
