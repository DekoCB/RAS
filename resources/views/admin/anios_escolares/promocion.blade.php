@extends('layouts.mantis')

@section('title', 'Promoción de alumnos | SuperAdmin')
@section('page-title', 'Promoción de alumnos')
@section('body-class', 'role-superadmin')

@push('styles')
    <link rel="stylesheet" href="{{ url('css/superadmin-dashboard.css') }}?v={{ filemtime(public_path('css/superadmin-dashboard.css')) }}">
    <style>
        .pr-card { background: #fff; border: 1px solid #e3e7f5; border-radius: 18px; box-shadow: 0 8px 26px rgba(17, 26, 82, .07); padding: 22px 26px; margin-bottom: 18px; }
        .pr-card h4 { margin: 0 0 6px; font-weight: 800; color: #0f1742; }
        .pr-card p { margin: 0; color: #5b6182; }
        .pr-top { display: flex; flex-wrap: wrap; gap: 14px; align-items: flex-end; justify-content: space-between; }
        .pr-top select { height: 42px; border-radius: 12px; border: 1.5px solid #d4d9ee; padding: 0 12px; font-weight: 600; min-width: 200px; }
        table.pr { width: 100%; border-collapse: collapse; font-size: .9rem; }
        table.pr th { background: #0f1742; color: #fff; padding: 10px 12px; text-align: left; position: sticky; top: 0; z-index: 2; }
        table.pr td { padding: 8px 12px; border-bottom: 1px solid #e9ecf8; }
        table.pr tr.grupo td { background: #eef1fb; font-weight: 800; color: #1d2a7a; }
        table.pr select { height: 34px; border-radius: 10px; border: 1.5px solid #d4d9ee; padding: 0 8px; font-weight: 600; }
        .pr-btn { height: 44px; padding: 0 22px; border-radius: 12px; border: 0; background: linear-gradient(135deg, #ff2b2b, #d40000); color: #fff; font-weight: 800; cursor: pointer; }
        .pr-ya { color: #8089ad; font-style: italic; }
        .pr-scroll { max-height: 66vh; overflow: auto; border-radius: 12px; border: 1px solid #e3e7f5; }
        html[data-bs-theme="dark"] .pr-card { background: #141b4a; border-color: #2a3380; } html[data-bs-theme="dark"] .pr-card h4 { color: #fff; } html[data-bs-theme="dark"] .pr-card p { color: #b9c2ee; }
        html[data-bs-theme="dark"] table.pr td { border-color: #2a3380; color: #e8ecff; } html[data-bs-theme="dark"] table.pr tr.grupo td { background: #1d2670; color: #fff; }
        html[data-bs-theme="dark"] table.pr select, html[data-bs-theme="dark"] .pr-top select { background: #0f1642; color: #fff; border-color: #3a46a0; }
    </style>
@endpush

@section('sidebar')
    @include('admin.partials.sidebar')
@endsection

@section('content')
<div class="pr-card">
    <div class="pr-top">
        <div>
            <h4>Promoción al año {{ $destino->nombre }}</h4>
            <p>Revisa a cada alumno y confirma. Pasan al siguiente grado (1.º Sec {{ $origen?->nombre }} → 2.º Sec {{ $destino->nombre }}) con la misma sección; las secciones que falten se crean solas.</p>
        </div>
        <form method="GET" action="{{ route('admin-sistema.anios-escolares.promocion', $destino) }}" class="d-flex gap-2 align-items-end">
            <div>
                <label class="small fw-bold text-muted d-block">Tomar alumnos del año</label>
                <select name="origen" onchange="this.form.submit()">
                    @foreach ($anios->where('id', '!=', $destino->id) as $a)
                        <option value="{{ $a->id }}" @selected($origen?->id === $a->id)>{{ $a->nombre }}</option>
                    @endforeach
                </select>
            </div>
        </form>
    </div>
</div>

@if (! $origen || $filas->isEmpty())
    <div class="pr-card"><p>No hay alumnos con matrícula activa en el año de origen.</p></div>
@else
    <form method="POST" action="{{ route('admin-sistema.anios-escolares.promover', $destino) }}"
          onsubmit="return confirm('¿Matricular a estos alumnos en {{ $destino->nombre }}?');">
        @csrf
        <input type="hidden" name="origen" value="{{ $origen->id }}">
        <div class="pr-card">
            <div class="pr-scroll">
                <table class="pr">
                    <thead><tr><th>Alumno</th><th>Ahora ({{ $origen->nombre }})</th><th>En {{ $destino->nombre }}</th><th style="width:210px;">Acción</th></tr></thead>
                    <tbody>
                        @foreach ($filas->groupBy('grado') as $grado => $lista)
                            <tr class="grupo">
                                <td colspan="3">{{ $grado }} · {{ $lista->count() }} alumnos</td>
                                <td>
                                    <select onchange="document.querySelectorAll('[data-g=&quot;{{ md5($grado) }}&quot;]:not([disabled])').forEach(function (s) { s.value = this.value; }, this)">
                                        <option value="">Aplicar a todo el grado…</option>
                                        <option value="promover">Promover</option>
                                        <option value="repetir">Repite grado</option>
                                        <option value="no">No continúa</option>
                                    </select>
                                </td>
                            </tr>
                            @foreach ($lista as $f)
                                <tr>
                                    <td>{{ $f->apellidos }}, {{ $f->nombres }}</td>
                                    <td>{{ $f->grado }} "{{ $f->seccion }}"</td>
                                    <td>{{ $f->siguiente ? $f->siguiente->nombre . ' "' . $f->seccion . '"' : 'Egresa del colegio' }}</td>
                                    <td>
                                        @if ($f->ya)
                                            <span class="pr-ya">Ya matriculado en {{ $destino->nombre }}</span>
                                        @else
                                            <select name="filas[{{ $f->id }}]" data-g="{{ md5($grado) }}">
                                                <option value="promover" @selected($f->siguiente)>Promover</option>
                                                <option value="repetir">Repite grado</option>
                                                <option value="no" @selected(! $f->siguiente)>No continúa</option>
                                            </select>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <small class="text-muted">No genera cuotas ni cargos: eso se hace en Matrículas/Pagos según el cronograma del nuevo año. Los alumnos inhabilitados no aparecen aquí.</small>
                <button class="pr-btn" type="submit">Matricular en {{ $destino->nombre }}</button>
            </div>
        </div>
    </form>
@endif
@endsection
