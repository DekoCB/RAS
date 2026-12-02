@extends('layouts.mantis')

@section('title', 'Panel Familia | R.A.S')
@section('page-title', 'Panel Familia')
@section('body-class', 'role-padre')

@section('content')
    <div class="mb-4">
        <h4 class="mb-1">Hola, {{ $apoderado ? $apoderado->nombres . ' ' . $apoderado->apellidos : auth()->user()->name }}</h4>
        <p class="text-muted mb-0">Resumen de tus hijos matriculados en R.A.S.</p>
    </div>

    @forelse ($resumen as $r)
        @php
            $e = $r['estudiante'];
            $a = $r['asistencias'];
            $totalAsis = $a->sum();
        @endphp
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <h5 class="mb-0">{{ $e->apellidos }} {{ $e->nombres }}</h5>
                    <small class="text-muted">{{ $r['seccion'] }}</small>
                </div>
                <div class="d-flex gap-2 flex-wrap">
                    <span class="badge bg-{{ $r['deuda_total'] > 0 ? 'warning text-dark' : 'success' }}">
                        {{ $r['deuda_total'] > 0 ? 'Deuda: S/ ' . number_format($r['deuda_total'], 2) . ' (' . $r['deuda_cuotas'] . ' cuotas)' : 'Sin deudas' }}
                    </span>
                    @if ($r['incidencias'])
                        <span class="badge bg-danger">{{ $r['incidencias'] }} incidencias</span>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <div class="row g-4">
                    <div class="col-lg-6">
                        <h6>Notas por curso</h6>
                        @if ($r['notas']->isEmpty())
                            <p class="text-muted small">Aun no hay notas registradas.</p>
                        @else
                            <table class="table table-sm mb-0">
                                @foreach ($r['notas'] as $n)
                                    <tr>
                                        <td>{{ $n['curso'] }}</td>
                                        <td class="text-end"><strong class="{{ $n['promedio'] < 11 ? 'text-danger' : '' }}">{{ $n['promedio'] }}</strong></td>
                                    </tr>
                                @endforeach
                            </table>
                        @endif
                    </div>
                    <div class="col-lg-6">
                        <h6>Asistencia ({{ $totalAsis }} dias registrados)</h6>
                        <p class="mb-3">
                            <span class="badge bg-success">Presente {{ $a['presente'] ?? 0 }}</span>
                            <span class="badge bg-warning text-dark">Tarde {{ ($a['tarde'] ?? 0) + ($a['tarde_justificada'] ?? 0) }}</span>
                            <span class="badge bg-danger">Falta {{ $a['ausente'] ?? 0 }}</span>
                            <span class="badge bg-info text-dark">Justificado {{ $a['justificado'] ?? 0 }}</span>
                        </p>
                        <h6>Citaciones proximas</h6>
                        @forelse ($r['citaciones'] as $c)
                            <div class="small mb-1">
                                {{ \Illuminate\Support\Carbon::parse($c->fecha)->format('d/m/Y') }} {{ substr($c->hora, 0, 5) }} - {{ $c->motivo }}
                                <span class="badge bg-secondary">{{ ucfirst($c->estado) }}</span>
                            </div>
                        @empty
                            <p class="text-muted small mb-0">No hay citaciones pendientes.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    @empty
        <div class="alert alert-info">Tu cuenta aun no tiene hijos vinculados. Pide a Secretaria que los registre.</div>
    @endforelse
@endsection
