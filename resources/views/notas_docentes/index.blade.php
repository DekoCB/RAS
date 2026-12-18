@extends('layouts.mantis')

@section('title', 'Notas de docentes | R.A.S')
@section('page-title', 'Notas de docentes')
@section('body-class', $perfil['body'])

@push('styles')
    <link rel="stylesheet" href="{{ url($perfil['css']) }}">
    <style>
        .rx-card { background: #fff; border: 1px solid #e3e7f5; border-radius: 16px; padding: 18px 20px; margin-top: 14px; box-shadow: 0 8px 22px rgba(17, 26, 82, .06); }
        .rx-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(190px, 1fr)); gap: 14px; margin-top: 14px; }
        .rx-item { background: #fff; border: 1px solid #e3e7f5; border-radius: 14px; overflow: hidden; }
        .rx-item img { width: 100%; height: 150px; object-fit: cover; display: block; background: #eef1fb; }
        .rx-item .rx-txt { padding: 10px 12px; }
        .rx-vacio { height: 150px; display: flex; align-items: center; justify-content: center; background: #eef1fb; color: #6b7194; }
        html[data-bs-theme="dark"] .rx-card, html[data-bs-theme="dark"] .rx-item { background: #141b4a; border-color: #2a3380; }
    </style>
@endpush

@if ($perfil['sidebar'])
    @section('sidebar')
        @include($perfil['sidebar'])
    @endsection
@endif

@section('content')
    @if (session('status'))<div class="alert alert-success mt-2">{{ session('status') }}</div>@endif
    @if ($errors->any())<div class="alert alert-danger mt-2">{{ $errors->first() }}</div>@endif

    <div class="rx-card">
        <p class="text-muted">Las notas que suben los docentes, solo para consulta.</p>
        <form method="GET" action="{{ route('notas-docentes.index') }}" class="row g-2">
            <div class="col-md-2"><label class="small fw-semibold">Año</label><select name="anio_escolar_id" class="form-select" onchange="this.form.submit()">@foreach ($anios as $a)<option value="{{ $a->id }}" @selected($anioId === $a->id)>{{ $a->nombre }}</option>@endforeach</select></div>
            <div class="col-md-2"><label class="small fw-semibold">Período</label><select name="periodo_academico_id" class="form-select"><option value="">Todos</option>@foreach ($periodosAcademicos as $p)<option value="{{ $p->id }}" @selected(($filtros['periodo_academico_id'] ?? '') == $p->id)>{{ $p->nombre }}</option>@endforeach</select></div>
            <div class="col-md-2"><label class="small fw-semibold">Evaluación</label><select name="periodo" class="form-select"><option value="">Todas</option>@foreach ($periodos as $p)<option value="{{ $p }}" @selected(($filtros['periodo'] ?? '') === $p)>{{ $p }}</option>@endforeach</select></div>
            <div class="col-md-3"><label class="small fw-semibold">Grado y sección</label><select name="seccion_id" class="form-select"><option value="">Todas</option>@foreach ($secciones as $s)<option value="{{ $s->id }}" @selected(($filtros['seccion_id'] ?? '') == $s->id)>{{ $s->grado?->nombre }} {{ $s->nombre }}</option>@endforeach</select></div>
            <div class="col-md-3"><label class="small fw-semibold">Curso</label><select name="curso_id" class="form-select"><option value="">Todos</option>@foreach ($cursos as $c)<option value="{{ $c->id }}" @selected(($filtros['curso_id'] ?? '') == $c->id)>{{ $c->nombre }}</option>@endforeach</select></div>
            <div class="col-md-4"><label class="small fw-semibold">Docente</label><select name="docente_id" class="form-select"><option value="">Todos</option>@foreach ($docentes as $d)<option value="{{ $d->id }}" @selected(($filtros['docente_id'] ?? '') == $d->id)>{{ $d->name }}</option>@endforeach</select></div>
            <div class="col-md-4"><label class="small fw-semibold">Alumno</label><input name="buscar" class="form-control" value="{{ $buscar }}" placeholder="Nombre, apellido o DNI"></div>
            <div class="col-md-4 d-flex align-items-end gap-2"><button class="btn btn-primary">Filtrar</button><a class="btn btn-outline-secondary" href="{{ route('notas-docentes.index') }}">Limpiar</a></div>
        </form>
    </div>
    <div class="rx-card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead><tr><th>Alumno</th><th>Grado y sección</th><th>Curso</th><th>Evaluación</th><th>Nota</th><th>Detalle</th><th>Docente</th><th>Actualizado</th></tr></thead>
                <tbody>
                @forelse ($notas as $n)
                    <tr>
                        <td>{{ $n->estudiante?->apellidos }}, {{ $n->estudiante?->nombres }}</td>
                        <td>{{ $n->seccion?->grado?->nombre }} {{ $n->seccion?->nombre }}</td>
                        <td>{{ $n->curso?->nombre }}</td>
                        <td>{{ $n->periodo }}</td>
                        <td><strong>{{ $n->valor ?? '-' }}</strong></td>
                        <td class="small">@foreach ($detalles->get(implode('|', [$n->estudiante_id, $n->curso_id, $n->seccion_id, $n->periodo_academico_id, $n->periodo]), []) as $d)<span class="d-inline-block me-2">{{ $d->nombre }}: <strong>{{ $d->nota }}</strong></span>@endforeach</td>
                        <td>{{ $n->docente?->name ?? '-' }}</td>
                        <td>{{ $n->updated_at?->format('d/m/Y') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-4">No hay notas con esos filtros.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-2">{{ $notas->links() }}</div>
    </div>
@endsection
