@extends('layouts.mantis')

@section('title', 'Consolidado de tardanzas | ' . $panelLabel)
@section('page-title', 'Consolidado mensual de tardanzas')
@section('body-class', $panelLabel === 'Director' ? 'role-director' : 'role-superadmin')

@push('styles')
    @if ($panelLabel === 'Director')
        <link rel="stylesheet" href="{{ url('css/director-dashboard.css') }}">
    @else
        <link rel="stylesheet" href="{{ url('css/superadmin-dashboard.css') }}?v={{ filemtime(public_path('css/superadmin-dashboard.css')) }}">
    @endif
    <style>
        .cs-card { background: #fff; border: 1px solid #e3e7f5; border-radius: 18px; box-shadow: 0 8px 26px rgba(17, 26, 82, .07); padding: 22px 26px; margin-top: 14px; }
        .cs-chips { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 12px; margin: 16px 0; }
        .cs-chip { background: #f4f6fd; border-radius: 14px; padding: 12px 16px; }
        .cs-chip span { display: block; font-size: .72rem; text-transform: uppercase; letter-spacing: .05em; color: #6b7194; font-weight: 700; }
        .cs-chip strong { font-size: 1.5rem; color: #0f1742; }
        .cs-chip.rojo strong { color: #c40000; }
        table.cs { width: 100%; border-collapse: collapse; font-size: .9rem; }
        table.cs th { background: #0b1644; color: #fff; padding: 10px; text-align: center; font-size: .74rem; text-transform: uppercase; letter-spacing: .05em; }
        table.cs th:first-child, table.cs td:first-child { text-align: left; }
        table.cs td { padding: 9px 10px; border-bottom: 1px solid #eef1fb; text-align: center; }
        table.cs tr.mucho td { background: #fff3f3; }
        html[data-bs-theme="dark"] .cs-card { background: #141b4a; border-color: #2a3380; }
        html[data-bs-theme="dark"] .cs-chip { background: #1d2670; } html[data-bs-theme="dark"] .cs-chip strong { color: #fff; }
        html[data-bs-theme="dark"] table.cs td { border-color: #2a3380; color: #e8ecff; }
    </style>
@endpush

@section('sidebar')
    @include($sidebarPartial)
@endsection

@section('content')
    @if (session('status'))<div class="alert alert-success mt-3">{{ session('status') }}</div>@endif
    <div class="cs-card">
        <div class="d-flex flex-wrap justify-content-between gap-2 align-items-start">
            <div>
                <h5 class="mb-1 fw-bold">Tardanzas de docentes · {{ $mesLabel }}</h5>
                <p class="text-muted mb-0">Solo se mide la hora de entrada. Hora límite de llegada: <strong>{{ $horaLimite }}</strong>. Los minutos se cuentan desde esa hora.</p>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                <a href="{{ route($indexRoute) }}" class="btn btn-outline-secondary">← Volver a asistencias</a>
                <a href="{{ route($excelRoute, request()->query()) }}" class="btn btn-success">Descargar Excel</a>
            </div>
        </div>

        <form method="GET" action="{{ route($consolidadoRoute) }}" class="d-flex flex-wrap gap-2 align-items-end mt-3">
            <div><label class="form-label mb-1">Mes</label><input type="month" name="mes" value="{{ $mes }}" class="form-control"></div>
            <div><label class="form-label mb-1">Docente</label><input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="Nombre, apellido o DNI"></div>
            <button class="btn btn-primary" type="submit">Ver</button>
        </form>

        <div class="cs-chips">
            <div class="cs-chip"><span>Docentes con entradas</span><strong>{{ $filas->count() }}</strong></div>
            <div class="cs-chip"><span>Días con tardanza</span><strong>{{ $filas->sum('tardanzas') }}</strong></div>
            <div class="cs-chip rojo"><span>Minutos tarde (total)</span><strong>{{ $filas->sum('minutos') }}</strong></div>
        </div>

        <div class="table-responsive">
            <table class="cs">
                <thead><tr><th>Docente</th><th>DNI</th><th>Días asistidos</th><th>A tiempo</th><th>Días con tardanza</th><th>Minutos tarde</th><th>Promedio (min)</th><th>Mayor atraso (min)</th></tr></thead>
                <tbody>
                @forelse ($filas as $f)
                    <tr class="{{ $f->minutos >= 60 ? 'mucho' : '' }}">
                        <td><strong>{{ $f->docente }}</strong></td>
                        <td>{{ $f->dni ?: '-' }}</td>
                        <td>{{ $f->dias }}</td>
                        <td>{{ $f->a_tiempo }}</td>
                        <td>{{ $f->tardanzas }}</td>
                        <td><strong>{{ $f->minutos }}</strong></td>
                        <td>{{ $f->promedio }}</td>
                        <td>{{ $f->maximo }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-muted py-4">No hay entradas registradas en {{ $mesLabel }}.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
