@extends('layouts.mantis')

@section('title', 'Credenciales | R.A.S')
@section('page-title', 'Credenciales de usuarios')
@section('body-class', 'role-superadmin')

@push('styles')
    <link rel="stylesheet" href="{{ url('css/superadmin-dashboard.css') }}">
    <style>
        .cr-clave { font-family: 'Courier New', monospace; font-weight: 700; letter-spacing: .5px; }
        .cr-oculta { color: #8d97c2; letter-spacing: 3px; }
    </style>
@endpush

@section('sidebar')
    @include('admin.partials.sidebar')
@endsection

@section('content')
    @if (session('status'))
        <div class="alert alert-success d-flex justify-content-between align-items-center flex-wrap gap-2">
            <span>{{ session('status') }}</span>
            @if (session('clave_nueva'))<span>Clave nueva: <code class="cr-clave fs-6">{{ session('clave_nueva') }}</code></span>@endif
        </div>
    @endif
    @if ($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

    <div class="mb-3">
        <small class="text-uppercase text-muted fw-bold">Solo SuperAdmin</small>
        <h4 class="mb-0">Usuarios y claves</h4>
        <small class="text-muted">La clave se ve mientras el usuario no la haya cambiado. Si la cambió, usa “Restablecer” para darle una nueva.</small>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-5"><label class="form-label mb-0">Buscar</label><input name="q" value="{{ $q }}" class="form-control" placeholder="Nombre, usuario o correo"></div>
                <div class="col-md-3"><label class="form-label mb-0">Rol</label>
                    <select name="rol" class="form-select"><option value="">Todos</option>@foreach ($roles as $r)<option @selected($rol === $r)>{{ $r }}</option>@endforeach</select></div>
                <div class="col-auto"><button class="btn btn-primary">Filtrar</button> <a href="{{ route('admin-sistema.credenciales.index') }}" class="btn btn-light">Limpiar</a></div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>Nombre</th><th>Rol</th><th>Usuario</th><th>Clave</th><th></th></tr></thead>
                <tbody>
                @forelse ($usuarios as $u)
                    @php $clave = $u->claveVisible(); @endphp
                    <tr>
                        <td class="fw-bold">{{ $u->name }}</td>
                        <td>@foreach ($u->roles as $r)<span class="badge bg-secondary">{{ $r->name }}</span> @endforeach</td>
                        <td class="cr-clave">{{ $u->dni ?: '—' }}</td>
                        <td>
                            @if ($clave)
                                <span class="cr-oculta" data-oculta>•••••••••</span>
                                <span class="cr-clave d-none" data-visible>{{ $clave }}</span>
                                <button type="button" class="btn btn-sm btn-outline-primary ms-2" data-ver>Ver</button>
                            @else
                                <span class="text-muted small">La cambió el usuario o no se conoce</span>
                            @endif
                        </td>
                        <td class="text-end text-nowrap">
                            <form method="POST" action="{{ route('admin-sistema.credenciales.restablecer', $u) }}" class="d-inline-flex gap-1"
                                  onsubmit="return confirm('¿Restablecer la clave de {{ addslashes($u->name) }}?')">
                                @csrf
                                <input name="clave" class="form-control form-control-sm" style="width:130px" placeholder="Nueva (opcional)" autocomplete="off">
                                <button class="btn btn-sm btn-warning">Restablecer</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">No hay usuarios con ese filtro.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $usuarios->links() }}</div>
    </div>

    <script>
        document.querySelectorAll('[data-ver]').forEach(function (b) {
            b.addEventListener('click', function () {
                var td = b.closest('td'), oculta = td.querySelector('[data-oculta]'), vis = td.querySelector('[data-visible]');
                var mostrar = vis.classList.contains('d-none');
                vis.classList.toggle('d-none', !mostrar); oculta.classList.toggle('d-none', mostrar);
                b.textContent = mostrar ? 'Ocultar' : 'Ver';
            });
        });
    </script>
@endsection
