@extends('layouts.mantis')

@php $admin = auth()->user()->hasRole('SuperAdmin'); @endphp
@section('title', 'Modificar mensualidades | Pagos')
@section('page-title', 'Modificar mensualidades')
@section('body-class', $admin ? 'role-superadmin' : 'role-secretaria')

@push('styles')
    <link rel="stylesheet" href="{{ url($admin ? 'css/superadmin-dashboard.css' : 'css/secretaria-dashboard.css') }}">
    <style>
        .mm-card { background: #fff; border: 1px solid #e3e7f5; border-radius: 18px; box-shadow: 0 8px 26px rgba(17, 26, 82, .07); padding: 24px 28px; margin-bottom: 18px; }
        .mm-card h5 { font-weight: 800; color: #0f1742; margin-bottom: 4px; }
        .mm-meses { display: flex; flex-wrap: wrap; gap: 8px; }
        .mm-meses label { display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border: 1.5px solid #d4d9ee; border-radius: 999px; font-weight: 700; font-size: .85rem; cursor: pointer; }
        .mm-meses input:checked + span { color: #fc0000; }
        .mm-res { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 12px; margin: 14px 0; }
        .mm-res div { background: #eef1fb; border-radius: 14px; padding: 12px 16px; }
        .mm-res small { display: block; color: #5b6182; font-weight: 700; font-size: .72rem; text-transform: uppercase; letter-spacing: .05em; }
        .mm-res b { font-size: 1.4rem; color: #0f1742; }
        html[data-bs-theme="dark"] .mm-card { background: #141b4a; border-color: #2a3380; } html[data-bs-theme="dark"] .mm-card h5, html[data-bs-theme="dark"] .mm-res b { color: #fff; }
        html[data-bs-theme="dark"] .mm-res div { background: #1d2670; } html[data-bs-theme="dark"] .mm-res small { color: #b9c2ee; }
        html[data-bs-theme="dark"] .mm-meses label { border-color: #3a46a0; }
    </style>
@endpush

@section('sidebar')
    @include($admin ? 'admin.partials.sidebar' : 'secretaria.partials.sidebar')
@endsection

@section('content')
@if (session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
@if ($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

<form method="GET" action="{{ route($rp . 'pagos.mensualidades') }}" id="mmForm">
    <input type="hidden" name="previa" value="1">
    <div class="mm-card">
        <h5>¿A quién y qué cuotas?</h5>
        <p class="text-muted mb-3">Solo se modifican cuotas <b>pendientes</b> de alumnos habilitados del año {{ $anio?->nombre }}. Lo ya pagado no cambia.</p>
        <div class="row g-3">
            <div class="col-md-3">
                <label class="form-label fw-bold">Concepto</label>
                <select name="concepto" class="form-select">
                    @foreach ($conceptos as $c)<option value="{{ $c->id }}" @selected($f['concepto'] === $c->id)>{{ $c->nombre }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-bold">Nivel</label>
                <select name="nivel" class="form-select">
                    <option value="">Todos</option>
                    @foreach (['Inicial', 'Primaria', 'Secundaria'] as $n)<option @selected($f['nivel'] === $n)>{{ $n }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-bold">Grado</label>
                <select name="grado_id" class="form-select">
                    <option value="">Todos</option>
                    @foreach ($grados as $g)<option value="{{ $g->id }}" @selected($f['grado'] === $g->id)>{{ $g->nombre }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-bold">Sección</label>
                <select name="seccion_id" class="form-select">
                    <option value="">Todas</option>
                    @foreach ($secciones as $s)<option value="{{ $s->id }}" @selected($f['seccion'] === $s->id)>{{ $s->grado->nombre }} "{{ $s->nombre }}"</option>@endforeach
                </select>
            </div>
            <div class="col-12">
                <label class="form-label fw-bold">Meses de vencimiento <small class="text-muted fw-normal">(ninguno = todos)</small></label>
                <div class="mm-meses">
                    @foreach ($meses as $n => $nom)
                        <label><input type="checkbox" name="meses[]" value="{{ $n }}" @checked(in_array($n, $f['meses']))><span>{{ $nom }}</span></label>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <div class="mm-card">
        <h5>¿Qué cambio aplicar?</h5>
        <div class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label fw-bold">Tipo de cambio</label>
                <select name="modo" class="form-select" id="mmModo">
                    <option value="monto" @selected($f['modo'] === 'monto')>Nuevo monto fijo (S/)</option>
                    <option value="porcentaje" @selected($f['modo'] === 'porcentaje')>Subir o bajar un porcentaje (%)</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-bold" id="mmEtq">Valor</label>
                <input type="number" step="0.01" name="valor" class="form-control" value="{{ $f['valor'] ?: '' }}" required>
            </div>
            <div class="col-md-3"><button class="btn btn-primary w-100">Ver qué cambiaría</button></div>
        </div>
    </div>
</form>

@if ($resumen)
    <div class="mm-card">
        <h5>Vista previa</h5>
        @if ($resumen['cantidad'] === 0)
            <p class="text-muted mb-0">No hay cuotas pendientes con esos filtros.</p>
        @else
            <div class="mm-res">
                <div><small>Cuotas a modificar</small><b>{{ $resumen['cantidad'] }}</b></div>
                <div><small>Alumnos</small><b>{{ $resumen['alumnos'] }}</b></div>
                <div><small>Total actual</small><b>S/ {{ number_format($resumen['actual'], 2) }}</b></div>
                <div><small>Total nuevo</small><b>S/ {{ number_format($resumen['nuevo'], 2) }}</b></div>
            </div>
            <table class="table table-sm">
                <thead><tr><th>Alumno</th><th>Grado</th><th>Cuota</th><th class="text-end">Antes</th><th class="text-end">Después</th></tr></thead>
                <tbody>
                    @foreach ($resumen['muestra'] as $m)
                        <tr><td>{{ $m->alumno }}</td><td>{{ $m->grado }}</td><td>{{ $m->periodo }}</td><td class="text-end">S/ {{ number_format($m->monto, 2) }}</td><td class="text-end fw-bold">S/ {{ number_format($m->nuevo, 2) }}</td></tr>
                    @endforeach
                </tbody>
            </table>
            @if ($resumen['cantidad'] > 15)<small class="text-muted">Se muestran 15 de {{ $resumen['cantidad'] }} cuotas.</small>@endif

            <form method="POST" action="{{ route($rp . 'pagos.mensualidades.aplicar') }}" class="mt-3"
                  onsubmit="return confirm('¿Aplicar el cambio a {{ $resumen['cantidad'] }} cuotas pendientes? Esta acción modifica los montos.');">
                @csrf
                <input type="hidden" name="concepto" value="{{ $f['concepto'] }}">
                <input type="hidden" name="nivel" value="{{ $f['nivel'] }}">
                <input type="hidden" name="grado_id" value="{{ $f['grado'] }}">
                <input type="hidden" name="seccion_id" value="{{ $f['seccion'] }}">
                @foreach ($f['meses'] as $m)<input type="hidden" name="meses[]" value="{{ $m }}">@endforeach
                <input type="hidden" name="modo" value="{{ $f['modo'] }}">
                <input type="hidden" name="valor" value="{{ $f['valor'] }}">
                <button class="btn btn-danger">Aplicar el cambio a {{ $resumen['cantidad'] }} cuotas</button>
            </form>
        @endif
    </div>
@endif

<script>
    (function () {
        var m = document.getElementById('mmModo'), e = document.getElementById('mmEtq');
        function t() { e.textContent = m.value === 'monto' ? 'Nuevo monto (S/)' : 'Porcentaje (ej. 10 sube 10 %, -5 baja 5 %)'; }
        m.addEventListener('change', t); t();
    })();
</script>
@endsection
