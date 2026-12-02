@extends('layouts.mantis')

@section('title', 'Historial Asistencias | Auxiliar')
@section('page-title', 'Historial de Asistencias')
@section('body-class', 'role-auxiliar')

@push('styles')
    <link rel="stylesheet" href="{{ url('css/auxiliar-dashboard.css') }}?v={{ time() }}">
@endpush

@section('sidebar')
    @include('auxiliar.partials.sidebar')
@endsection

@section('content')
    <div class="card jp-search-card mt-2">
        <div class="card-body">
            <form method="GET" action="{{ route('auxiliar.asistencias.historial') }}">
                <div class="row g-3 align-items-end">
                    <div class="col-lg-4">
                        <label class="form-label">Secci&oacute;n</label>
                        <select name="seccion_id" class="form-select">
                            <option value="">Todas las secciones</option>
                            @foreach ($seccionesAsignadas as $sec)
                                <option value="{{ $sec->id }}" @selected((string) $seccionId === (string) $sec->id)>
                                    {{ $sec->grado?->nombre }} - {{ $sec->nombre }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-lg-3">
                        <label class="form-label">Fecha</label>
                        <select name="fecha" class="form-select">
                            <option value="">Selecciona fecha</option>
                            @foreach ($fechasDisponibles as $f)
                                <option value="{{ $f }}" @selected($fecha === $f)>
                                    {{ \Carbon\Carbon::parse($f)->format('d/m/Y') }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-lg-2 d-grid">
                        <button class="btn jp-btn-search" type="submit">Filtrar</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="card mt-3">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Secci&oacute;n</th>
                            <th>Estudiante</th>
                            <th class="text-center">Estado</th>
                            <th class="text-center">Ingreso / Salida</th>
                            <th class="text-center">Justificación</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($asistencias as $a)
                            @php
                                $norm = $a->estadoNormalizado();
                                $just = $a->justificada || $norm === 'justificado';
                                $pill = match (true) {
                                    $norm === 'presente' => 'aux-pill--ok',
                                    $norm === 'tarde'    => 'aux-pill--warn',
                                    $just                => 'aux-pill--neutral',
                                    default              => 'aux-pill--danger',
                                };
                            @endphp
                            <tr>
                                <td>{{ \Carbon\Carbon::parse($a->fecha)->format('d/m/Y') }}</td>
                                <td>{{ $a->seccion?->grado?->nombre }} - {{ $a->seccion?->nombre }}</td>
                                <td class="fw-bold">{{ $a->estudiante?->apellidos }}, {{ $a->estudiante?->nombres }}</td>
                                <td class="text-center">
                                    <span class="aux-pill {{ $pill }}">{{ $a->etiquetaDetallada() }}</span>
                                </td>
                                <td class="text-center small text-muted">
                                    {{ $a->hora_ingreso ? substr($a->hora_ingreso, 0, 5) : '—' }} / {{ $a->hora_salida ? substr($a->hora_salida, 0, 5) : '—' }}
                                </td>
                                <td class="text-center">
                                    @if ($a->justificacion_estado === 'pendiente')
                                        <span class="aux-pill aux-pill--warn">Solicitud pendiente</span>
                                        <a href="{{ route('justificaciones.index') }}" class="small d-block">Revisar</a>
                                    @elseif (in_array($norm, ['ausente', 'tarde'], true) || $norm === 'justificado')
                                        <form method="POST" action="{{ route('justificaciones.marcar', $a) }}" class="d-inline">
                                            @csrf
                                            <input type="hidden" name="justificada" value="{{ $just ? 0 : 1 }}">
                                            <button class="btn btn-sm {{ $just ? 'btn-outline-secondary' : 'btn-outline-primary' }}">{{ $just ? 'Quitar justificación' : 'Marcar justificada' }}</button>
                                        </form>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">
                                    @if ($fecha)
                                        No hay registros para la fecha seleccionada.
                                    @else
                                        Selecciona una fecha para ver el historial.
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @if ($asistencias->hasPages())
        <div class="mt-3">{{ $asistencias->links() }}</div>
    @endif
@endsection
