@php
    $gravColor = ['Leve' => 'success', 'Moderada' => 'warning text-dark', 'Grave' => 'danger', 'Critica' => 'dark'];
@endphp
<div>
    <h6 class="mb-0">{{ $estudiante->apellidos }} {{ $estudiante->nombres }}</h6>
    <small class="text-muted">{{ $incidencias->count() }} incidencia(s) registrada(s)</small>

    <form method="POST" action="{{ route('secretaria.incidencias.store') }}" class="row g-2 align-items-end my-3 p-3 border rounded bg-light">
        @csrf
        <input type="hidden" name="estudiante_id" value="{{ $estudiante->id }}">
        <input type="hidden" name="anio_escolar_id" value="{{ $anioId }}">
        <input type="hidden" name="desde_alumnos" value="1">
        <div class="col-6 col-md-3"><label class="form-label mb-0 small">Fecha</label><input type="date" name="fecha_reporte" class="form-control form-control-sm" value="{{ now()->toDateString() }}" required></div>
        <div class="col-6 col-md-3"><label class="form-label mb-0 small">Tipo</label>
            <select name="tipo" class="form-select form-select-sm" required>@foreach ($tipos as $t)<option>{{ $t }}</option>@endforeach</select></div>
        <div class="col-6 col-md-3"><label class="form-label mb-0 small">Gravedad</label>
            <select name="gravedad" class="form-select form-select-sm" required>@foreach ($gravedades as $g)<option>{{ $g }}</option>@endforeach</select></div>
        <div class="col-12 col-md-9"><label class="form-label mb-0 small">Detalle</label><textarea name="descripcion" rows="2" class="form-control form-control-sm" required></textarea></div>
        <div class="col-12 col-md-3"><button class="btn btn-sm btn-primary w-100">Agregar</button></div>
    </form>

    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead><tr><th>Fecha</th><th>Día</th><th>Detalle</th><th>Profesor</th><th>Materia</th><th>Tipo</th><th>Gravedad</th><th>Estado</th></tr></thead>
            <tbody>
            @forelse ($incidencias as $i)
                @php $f = \Illuminate\Support\Carbon::parse($i->fecha_reporte); @endphp
                <tr>
                    <td class="text-nowrap">{{ $f->format('d/m/Y') }}</td>
                    <td>{{ ucfirst($f->locale('es')->isoFormat('dddd')) }}</td>
                    <td>{{ $i->descripcion }}</td>
                    <td>{{ $i->reportadoPor?->name ?? '-' }}</td>
                    <td>{{ $i->curso?->nombre ?? '-' }}</td>
                    <td>{{ $i->tipo }}</td>
                    <td><span class="badge bg-{{ $gravColor[$i->gravedad] ?? 'secondary' }}">{{ $i->gravedad }}</span></td>
                    <td>{{ ucfirst(str_replace('_', ' ', $i->estado)) }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-muted py-3">Este alumno no tiene incidencias.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
