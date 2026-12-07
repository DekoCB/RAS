@extends('layouts.mantis')

@section('title', 'Credenciales | SuperAdmin')
@section('page-title', 'Credenciales de usuarios')
@section('body-class', 'role-superadmin')

@push('styles')
    <link rel="stylesheet" href="{{ url('css/superadmin-dashboard.css') }}?v={{ filemtime(public_path('css/superadmin-dashboard.css')) }}">
    <link rel="stylesheet" href="{{ url('css/admin-usuarios.css') }}?v={{ filemtime(public_path('css/admin-usuarios.css')) }}">
    <style>
        .cr-clave { font-family: 'Courier New', monospace; font-weight: 700; letter-spacing: .5px; font-size: .95rem; }
        .cr-oculta { color: #8d97c2; letter-spacing: 3px; }
        .cr-restablecer { display: inline-flex; gap: 6px; align-items: center; }
        .cr-restablecer input { width: 140px; height: 34px; border: 1px solid #d4d9ee; border-radius: 10px; padding: 0 10px; font-size: .82rem; }
    </style>
@endpush

@section('sidebar')
    @include('admin.partials.sidebar')
@endsection

@section('content')
@php
    $avatarClase = ['estudiantes' => 'av-estudiante', 'docentes' => 'av-docente', 'auxiliares' => 'av-auxiliar', 'secretarias' => 'av-secretaria', 'directores' => 'av-director', 'administradores' => 'av-director', 'otros' => 'av-secretaria'];
    $badgeClase = ['Director' => 'usr-badge-director', 'Secretaria' => 'usr-badge-secretaria', 'Docente' => 'usr-badge-docente', 'Estudiante' => 'usr-badge-estudiante', 'Auxiliar' => 'usr-badge-auxiliar'];
@endphp

<div class="usr-wrap">
    <div class="usr-header">
        <div class="usr-header-left">
            <h4><i data-feather="key"></i> Credenciales de usuarios</h4>
            <p>Solo el SuperAdmin ve las claves. Si el usuario cambió la suya, usa “Restablecer” para darle una nueva.</p>
        </div>
    </div>

    @if (session('status'))
        <div class="alert alert-success d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3" style="border-radius:12px;">
            <span><i data-feather="check-circle" style="width:16px;height:16px;"></i> {{ session('status') }}</span>
            @if (session('clave_nueva'))<span>Clave nueva: <code class="cr-clave fs-6">{{ session('clave_nueva') }}</code></span>@endif
        </div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger mb-3" style="border-radius:12px;">{{ $errors->first() }}</div>
    @endif

    <div class="usr-tabs">
        @foreach ($tabs as $clave => [$etiqueta, $icono])
            <a class="usr-tab {{ $tab === $clave ? 'is-active' : '' }}" href="{{ route('admin-sistema.credenciales.index', ['tab' => $clave]) }}">
                <i data-feather="{{ $icono }}"></i>
                {{ $etiqueta }}
                <span class="usr-tab-count">{{ $conteos[$clave] }}</span>
            </a>
        @endforeach
    </div>

    <div class="usr-card">
        <div class="usr-card-header">
            <h6 class="usr-card-title"><i data-feather="{{ $tabs[$tab][1] }}"></i> {{ $tabs[$tab][0] }}</h6>
            <form method="GET" action="{{ route('admin-sistema.credenciales.index') }}" class="usr-search-form">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <div class="usr-search-wrap">
                    <span class="usr-search-icon"><i data-feather="search"></i></span>
                    <input type="text" name="q" placeholder="Buscar por nombre, usuario o correo..." value="{{ $q }}">
                </div>
                <button type="submit" class="usr-search-btn"><i data-feather="search"></i> Buscar</button>
                @if ($q)
                    <a href="{{ route('admin-sistema.credenciales.index', ['tab' => $tab]) }}" class="usr-search-btn" style="background:linear-gradient(135deg,#64748b,#94a3b8);"><i data-feather="x"></i></a>
                @endif
            </form>
        </div>

        <div class="table-responsive">
            <table class="usr-table">
                <thead>
                    <tr><th>Usuario</th><th>Usuario de acceso</th><th>Rol</th><th>Clave</th><th>Restablecer</th></tr>
                </thead>
                <tbody>
                    @forelse ($usuarios as $u)
                        @php
                            $clave = $u->claveVisible();
                            $rolNombre = $u->roles->first()?->name ?? '—';
                        @endphp
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="usr-avatar {{ $avatarClase[$tab] }}">{{ strtoupper(substr($u->name ?? 'U', 0, 1)) }}</div>
                                    <span class="usr-user-name">{{ $u->name }}</span>
                                </div>
                            </td>
                            <td class="cr-clave">{{ $u->dni ?: '—' }}</td>
                            <td>@foreach ($u->roles as $r)<span class="usr-badge {{ $badgeClase[$r->name] ?? 'usr-badge-default' }}">{{ $r->name }}</span> @endforeach</td>
                            <td style="white-space:nowrap;">
                                @if ($clave)
                                    <span class="cr-oculta" data-oculta>•••••••••</span>
                                    <span class="cr-clave d-none" data-visible>{{ $clave }}</span>
                                    <button type="button" class="usr-action-btn ms-2" data-ver><i data-feather="eye"></i> Ver</button>
                                @else
                                    <span class="usr-date">La cambió el usuario o no se conoce</span>
                                @endif
                            </td>
                            <td>
                                <form method="POST" action="{{ route('admin-sistema.credenciales.restablecer', $u) }}" class="cr-restablecer"
                                      onsubmit="return confirm('¿Restablecer la clave de {{ addslashes($u->name) }}?')">
                                    @csrf
                                    <input name="clave" placeholder="Nueva (opcional)" autocomplete="off">
                                    <button class="usr-action-btn"><i data-feather="refresh-cw"></i> Restablecer</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><div class="usr-empty"><i data-feather="{{ $tabs[$tab][1] }}"></i><p>No hay {{ strtolower($tabs[$tab][0]) }} con esa búsqueda.</p></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($usuarios->hasPages())
            <div class="usr-pagination jp-table-pagination">{{ $usuarios->links() }}</div>
        @endif
    </div>
</div>

<script>
    document.querySelectorAll('[data-ver]').forEach(function (b) {
        b.addEventListener('click', function () {
            var td = b.closest('td'), oculta = td.querySelector('[data-oculta]'), vis = td.querySelector('[data-visible]');
            var mostrar = vis.classList.contains('d-none');
            vis.classList.toggle('d-none', !mostrar); oculta.classList.toggle('d-none', mostrar);
            b.lastChild.textContent = mostrar ? ' Ocultar' : ' Ver';
        });
    });
</script>
@endsection
