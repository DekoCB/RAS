@extends('layouts.mantis')

@section('title', 'Ficha de personal | R.A.S')
@section('page-title', 'Ficha de personal')
@section('body-class', 'role-director')

@push('styles')
    <link rel="stylesheet" href="{{ url('css/director-dashboard.css') }}">
@endpush

@section('sidebar')
    @include('director.partials.sidebar')
@endsection

@section('content')
    @include('director.personal._tabs', ['user' => $user, 'activa' => 'ficha'])

    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <form method="POST" action="{{ route('director.personal.ficha.guardar', $user) }}" enctype="multipart/form-data" class="card">
        @csrf
        <div class="card-header">
            <small class="text-uppercase text-muted fw-bold">Ficha</small>
            <h5 class="mb-0">Registro de personal</h5>
            <small class="text-muted">Datos laborales, acceso y fotografía.</small>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Tipo</label>
                    <input class="form-control" value="{{ $esAuxiliar ? 'AUXILIAR' : 'PROFESOR(A)' }}" disabled>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Documento</label>
                    <input name="documento" class="form-control" value="{{ old('documento', $docente->dni) }}" maxlength="20">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Nombres</label>
                    <input name="nombres" class="form-control" value="{{ old('nombres', $docente->nombres) }}" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Apellidos</label>
                    <input name="apellidos" class="form-control" value="{{ old('apellidos', $docente->apellidos) }}" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Dirección</label>
                    <input name="direccion" class="form-control" value="{{ old('direccion', $docente->direccion) }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" value="{{ old('email', $user->email) }}" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Teléfono</label>
                    <input name="telefono" class="form-control" value="{{ old('telefono', $docente->telefono) }}">
                </div>

                <div class="col-md-3">
                    <label class="form-label">Usuario</label>
                    <input name="usuario" class="form-control" value="{{ old('usuario', $user->dni) }}" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Clave nueva</label>
                    <input type="password" name="clave" class="form-control" placeholder="Dejar vacío para no cambiarla" autocomplete="new-password">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Área / especialidad</label>
                    <input name="especialidad" class="form-control" value="{{ old('especialidad', $docente->especialidad) }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Sueldo mensual (S/)</label>
                    <input type="number" step="0.01" min="0" name="sueldo" class="form-control" value="{{ old('sueldo', $docente->sueldo) }}">
                </div>

                <div class="col-md-3">
                    <label class="form-label">Cuenta</label>
                    <input name="cuenta" class="form-control" value="{{ old('cuenta', $docente->cuenta) }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Fecha de planilla</label>
                    <input type="date" name="fecha_planilla" class="form-control" value="{{ old('fecha_planilla', optional($docente->fecha_planilla)->format('Y-m-d') ?? ($docente->fecha_planilla ? \Illuminate\Support\Carbon::parse($docente->fecha_planilla)->format('Y-m-d') : '')) }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">AFP</label>
                    <input name="afp" class="form-control" value="{{ old('afp', $docente->afp) }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Seguro</label>
                    <input name="seguro" class="form-control" value="{{ old('seguro', $docente->seguro) }}">
                </div>

                <div class="col-md-3">
                    <label class="form-label">Código de tarjeta</label>
                    <input class="form-control" value="{{ $docente->carnet_codigo ?? $user->carnet_codigo }}" disabled>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Estado</label>
                    <select name="estado" class="form-select">
                        <option value="activo" @selected(old('estado', $docente->estado) === 'activo')>ACTIVO</option>
                        <option value="inactivo" @selected(old('estado', $docente->estado) === 'inactivo')>INACTIVO</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Fecha de cese</label>
                    <input type="date" name="fecha_cese" class="form-control" value="{{ old('fecha_cese', $docente->fecha_cese ? \Illuminate\Support\Carbon::parse($docente->fecha_cese)->format('Y-m-d') : '') }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Motivo de cese</label>
                    <input name="motivo_cese" class="form-control" value="{{ old('motivo_cese', $docente->motivo_cese) }}">
                </div>

                <div class="col-md-8">
                    <label class="form-label">Observación</label>
                    <textarea name="observacion" rows="4" class="form-control">{{ old('observacion', $docente->observacion) }}</textarea>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Imagen (512 × 512 px)</label>
                    <input type="file" name="foto" accept="image/*" class="form-control" id="foto">
                    <div class="mt-2">
                        <img id="vista" alt="" width="96" height="96" class="rounded-circle border" style="object-fit:cover;{{ $user->avatar_path ? '' : 'display:none' }}"
                             src="{{ $user->avatar_path ? \Illuminate\Support\Facades\Storage::url($user->avatar_path) : '' }}">
                    </div>
                </div>
            </div>
        </div>
        <div class="card-footer d-flex justify-content-end gap-2">
            <a href="{{ route('director.personal.index') }}" class="btn btn-light">Cancelar</a>
            <button class="btn btn-primary">Guardar</button>
        </div>
    </form>

    <script>
        document.getElementById('foto').addEventListener('change', function () {
            var f = this.files[0], img = document.getElementById('vista');
            if (!f) return;
            img.src = URL.createObjectURL(f);
            img.style.display = 'inline-block';
        });
    </script>
@endsection
