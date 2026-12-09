@extends('layouts.mantis')

@section('title', 'Registrar personal | R.A.S')
@section('page-title', 'Registrar personal')
@section('body-class', 'role-director')

@push('styles')
    <link rel="stylesheet" href="{{ url('css/director-dashboard.css') }}">
@endpush

@section('sidebar')
    @include('director.partials.sidebar')
@endsection

@section('content')
    @if ($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <form method="POST" action="{{ route('director.personal.crear') }}" enctype="multipart/form-data" class="card">
        @csrf
        <div class="card-header">
            <small class="text-uppercase text-muted fw-bold">Ficha</small>
            <h5 class="mb-0">Registro de personal</h5>
            <small class="text-muted">Datos laborales, acceso y fotografía. Docente, administrativo, personal de limpieza u otro.</small>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Tipo</label>
                    <select name="tipo" id="tipo" class="form-select" required>
                        <option value="">-- Seleccione --</option>
                        @foreach ($tipos as $clave => [$etiqueta, $acceso])
                            <option value="{{ $clave }}" data-acceso="{{ $acceso ? 1 : 0 }}" @selected(old('tipo') === $clave)>{{ $etiqueta }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Documento</label>
                    <input name="documento" class="form-control" value="{{ old('documento') }}" maxlength="20" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Nombres</label>
                    <input name="nombres" class="form-control" value="{{ old('nombres') }}" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Apellidos</label>
                    <input name="apellidos" class="form-control" value="{{ old('apellidos') }}" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Dirección</label>
                    <input name="direccion" class="form-control" value="{{ old('direccion') }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" value="{{ old('email') }}" data-acceso>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Teléfono</label>
                    <input name="telefono" class="form-control" value="{{ old('telefono') }}">
                </div>

                <div class="col-md-3">
                    <label class="form-label">Usuario</label>
                    <input name="usuario" class="form-control" value="{{ old('usuario') }}" data-acceso>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Clave</label>
                    <input type="password" name="clave" class="form-control" placeholder="Si la dejas vacía, será el documento" autocomplete="new-password" data-acceso>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Área / especialidad</label>
                    <input name="especialidad" class="form-control" value="{{ old('especialidad') }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Sueldo mensual (S/)</label>
                    <input type="number" step="0.01" min="0" name="sueldo" class="form-control" value="{{ old('sueldo') }}">
                </div>

                <div class="col-md-3">
                    <label class="form-label">Cuenta</label>
                    <input name="cuenta" class="form-control" value="{{ old('cuenta') }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Fecha de planilla</label>
                    <input type="date" name="fecha_planilla" class="form-control" value="{{ old('fecha_planilla', now()->toDateString()) }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">AFP</label>
                    <input name="afp" class="form-control" value="{{ old('afp') }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Seguro</label>
                    <input name="seguro" class="form-control" value="{{ old('seguro') }}">
                </div>

                <div class="col-md-3">
                    <label class="form-label">Código de tarjeta</label>
                    <input class="form-control" value="{{ $codigo }}" disabled>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Estado</label>
                    <select name="estado" class="form-select">
                        <option value="activo" @selected(old('estado', 'activo') === 'activo')>ACTIVO</option>
                        <option value="inactivo" @selected(old('estado') === 'inactivo')>INACTIVO</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Fecha de cese</label>
                    <input type="date" name="fecha_cese" class="form-control" value="{{ old('fecha_cese') }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Motivo de cese</label>
                    <input name="motivo_cese" class="form-control" value="{{ old('motivo_cese') }}">
                </div>

                <div class="col-md-8">
                    <label class="form-label">Observación</label>
                    <textarea name="observacion" rows="4" class="form-control">{{ old('observacion') }}</textarea>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Imagen (512 × 512 px)</label>
                    <input type="file" name="foto" accept="image/*" class="form-control" id="foto">
                    <div class="mt-2">
                        <img id="vista" alt="" width="96" height="96" class="rounded-circle border" style="object-fit:cover;display:none">
                    </div>
                </div>
            </div>
            <p class="text-muted small mt-3 mb-0" id="avisoAcceso" style="display:none;">Este tipo de personal no tiene usuario en el sistema: no necesita email, usuario ni clave.</p>
        </div>
        <div class="card-footer d-flex justify-content-end gap-2">
            <a href="{{ route('director.personal.index') }}" class="btn btn-light">Cancelar</a>
            <button class="btn btn-primary">Guardar</button>
        </div>
    </form>

    <script>
        (function () {
            var tipo = document.getElementById('tipo');
            function acceso() {
                var op = tipo.options[tipo.selectedIndex], con = !op || op.dataset.acceso !== '0';
                document.querySelectorAll('[data-acceso]').forEach(function (e) { if (e.tagName === 'INPUT') { e.disabled = !con; e.required = con && e.name !== 'clave'; } });
                document.getElementById('avisoAcceso').style.display = con ? 'none' : 'block';
            }
            tipo.addEventListener('change', acceso); acceso();
            document.getElementById('foto').addEventListener('change', function () {
                var f = this.files[0], img = document.getElementById('vista'); if (!f) return;
                img.src = URL.createObjectURL(f); img.style.display = 'inline-block';
            });
        })();
    </script>
@endsection
