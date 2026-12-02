@extends('layouts.mantis')

@section('title', 'Proveedores | R.A.S')
@section('page-title', 'Proveedores')
@section('body-class', 'role-superadmin')

@push('styles')
    <link rel="stylesheet" href="{{ url('css/superadmin-dashboard.css') }}?v={{ filemtime(public_path('css/superadmin-dashboard.css')) }}">
@endpush

@section('sidebar')
    @include('admin.partials.sidebar')
@endsection

@section('content')
    @if (session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
    @if ($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <div class="d-flex justify-content-between align-items-end flex-wrap gap-3 mb-3">
        <div>
            <small class="text-uppercase text-muted fw-bold">Compras y abastecimiento</small>
            <h4 class="mb-0">Listado de proveedores</h4>
            <small class="text-muted">Edita fichas y gestiona cuentas bancarias.</small>
        </div>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalProveedor" data-nuevo="1">+ Agregar</button>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-3"><label class="form-label mb-0">DNI / RUC</label><input name="documento" class="form-control" value="{{ $documento }}"></div>
                <div class="col-md-5"><label class="form-label mb-0">Proveedor o alias</label><input name="nombre" class="form-control" value="{{ $nombre }}"></div>
                <div class="col-auto"><button class="btn btn-primary">Buscar</button> <a href="{{ route('admin-sistema.proveedores.index') }}" class="btn btn-light">Restablecer</a></div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>Acciones</th><th>Alias</th><th>Proveedor</th><th>RUC/DNI</th><th>Dirección</th><th>Teléfono</th><th>Email</th><th>Egresos</th></tr></thead>
                <tbody>
                @forelse ($proveedores as $p)
                    <tr>
                        <td class="text-nowrap">
                            <button class="btn btn-sm btn-primary" title="Editar" data-bs-toggle="modal" data-bs-target="#modalProveedor"
                                    data-url="{{ route('admin-sistema.proveedores.update', $p) }}"
                                    data-prov="{{ json_encode($p->only(['tipo_documento', 'documento', 'alias', 'nombre', 'direccion', 'telefono', 'email'])) }}">Editar</button>
                            <button class="btn btn-sm btn-success" title="Cuentas bancarias" data-bs-toggle="modal" data-bs-target="#cuentas{{ $p->id }}">Cuentas ({{ $p->cuentas->count() }})</button>
                            <form method="POST" action="{{ route('admin-sistema.proveedores.destroy', $p) }}" class="d-inline" onsubmit="return confirm('¿Eliminar a este proveedor?')">
                                @csrf @method('DELETE')<button class="btn btn-sm btn-danger" title="Eliminar">×</button>
                            </form>
                        </td>
                        <td>{{ $p->alias }}</td>
                        <td class="fw-bold">{{ $p->nombre }}</td>
                        <td>{{ $p->documento ?? '—' }}</td>
                        <td>{{ $p->direccion ?? '—' }}</td>
                        <td>{{ $p->telefono }}</td>
                        <td>{{ $p->email }}</td>
                        <td>{{ $p->egresos_count }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-4">No hay proveedores registrados.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer small text-muted">{{ $proveedores->count() }} registros. Al registrar un egreso en Finanzas puedes elegir el proveedor.</div>
    </div>

    {{-- Ficha --}}
    <div class="modal fade" id="modalProveedor" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <form method="POST" id="formProveedor" action="{{ route('admin-sistema.proveedores.store') }}" class="modal-content">
                @csrf
                <input type="hidden" name="_method" value="POST" id="metodoProveedor">
                <div class="modal-header">
                    <div><small class="text-uppercase text-muted fw-bold">Ficha</small><h5 class="modal-title">Registro de proveedor</h5><small class="text-muted">Datos comerciales y de contacto.</small></div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-3"><label class="form-label">Tipo</label>
                            <select name="tipo_documento" class="form-select"><option>RUC</option><option>DNI</option></select></div>
                        <div class="col-md-3"><label class="form-label">RUC/DNI</label><input name="documento" class="form-control" maxlength="11" inputmode="numeric"></div>
                        <div class="col-md-2"><label class="form-label">Alias</label><input name="alias" class="form-control" maxlength="80"></div>
                        <div class="col-md-4"><label class="form-label">Proveedor</label><input name="nombre" class="form-control" required></div>
                        <div class="col-md-6"><label class="form-label">Dirección</label><input name="direccion" class="form-control"></div>
                        <div class="col-md-3"><label class="form-label">Teléfono</label><input name="telefono" class="form-control"></div>
                        <div class="col-md-3"><label class="form-label">Email</label><input type="email" name="email" class="form-control"></div>
                    </div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-primary">Guardar</button></div>
            </form>
        </div>
    </div>

    {{-- Cuentas bancarias --}}
    @foreach ($proveedores as $p)
        <div class="modal fade" id="cuentas{{ $p->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <div><small class="text-uppercase text-muted fw-bold">Cuentas</small><h5 class="modal-title">{{ $p->nombre }}</h5></div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <form method="POST" action="{{ route('admin-sistema.proveedores.cuentas.store', $p) }}" class="row g-2 align-items-end mb-3">
                            @csrf
                            <div class="col-md-3"><label class="form-label mb-0 small">Banco</label><input name="banco" class="form-control form-control-sm" required></div>
                            <div class="col-md-3"><label class="form-label mb-0 small">N.° de cuenta</label><input name="numero" class="form-control form-control-sm" required></div>
                            <div class="col-md-3"><label class="form-label mb-0 small">CCI</label><input name="cci" class="form-control form-control-sm"></div>
                            <div class="col-md-3"><label class="form-label mb-0 small">Titular</label><input name="titular" class="form-control form-control-sm"></div>
                            <div class="col-md-2"><label class="form-label mb-0 small">Moneda</label><select name="moneda" class="form-select form-select-sm"><option value="PEN">Soles</option><option value="USD">Dólares</option></select></div>
                            <div class="col-auto"><button class="btn btn-sm btn-primary">Agregar cuenta</button></div>
                        </form>
                        <table class="table table-sm mb-0">
                            <thead><tr><th></th><th>Banco</th><th>Cuenta</th><th>CCI</th><th>Titular</th><th>Moneda</th></tr></thead>
                            <tbody>
                            @forelse ($p->cuentas as $c)
                                <tr>
                                    <td><form method="POST" action="{{ route('admin-sistema.proveedores.cuentas.destroy', [$p, $c]) }}" onsubmit="return confirm('¿Eliminar la cuenta?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">×</button></form></td>
                                    <td>{{ $c->banco }}</td><td>{{ $c->numero }}</td><td>{{ $c->cci }}</td><td>{{ $c->titular }}</td><td>{{ $c->moneda === 'USD' ? 'US$' : 'S/' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted">Sin cuentas registradas.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    @endforeach

    <script>
        (function () {
            var modal = document.getElementById('modalProveedor'), form = document.getElementById('formProveedor');
            var storeUrl = form.action;
            modal.addEventListener('show.bs.modal', function (ev) {
                var b = ev.relatedTarget;
                form.reset();
                if (b && b.dataset.prov) {
                    var d = JSON.parse(b.dataset.prov);
                    form.action = b.dataset.url;
                    document.getElementById('metodoProveedor').value = 'PUT';
                    Object.keys(d).forEach(function (k) { if (form.elements[k]) form.elements[k].value = d[k] || (k === 'tipo_documento' ? 'RUC' : ''); });
                } else {
                    form.action = storeUrl;
                    document.getElementById('metodoProveedor').value = 'POST';
                }
            });
            @if (request('abrir'))
                var m = document.getElementById('cuentas{{ (int) request('abrir') }}');
                if (m) new bootstrap.Modal(m).show();
            @endif
        })();
    </script>
@endsection
