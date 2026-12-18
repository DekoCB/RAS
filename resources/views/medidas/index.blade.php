@extends('layouts.mantis')

@section('title', 'Talla y peso | R.A.S')
@section('page-title', 'Talla y peso')
@section('body-class', $perfil['body'])

@push('styles')
    <link rel="stylesheet" href="{{ url($perfil['css']) }}">
    <style>
        .md-card { background: #fff; border: 1px solid #e3e7f5; border-radius: 18px; padding: 20px 24px; margin-top: 14px; box-shadow: 0 8px 26px rgba(17, 26, 82, .07); }
        table.md { width: 100%; border-collapse: collapse; }
        table.md th { background: #0b1644; color: #fff; padding: 9px 10px; font-size: .74rem; text-transform: uppercase; }
        table.md td { padding: 6px 10px; border-bottom: 1px solid #eef1fb; }
        table.md input { width: 110px; }
        html[data-bs-theme="dark"] .md-card { background: #141b4a; border-color: #2a3380; }
        html[data-bs-theme="dark"] table.md td { border-color: #2a3380; color: #e8ecff; }
    </style>
@endpush

@section('sidebar')
    @include($perfil['sidebar'])
@endsection

@section('content')
    @if (session('status'))<div class="alert alert-success mt-2">{{ session('status') }}</div>@endif
    @if ($errors->any())<div class="alert alert-danger mt-2">{{ $errors->first() }}</div>@endif

    <div class="md-card">
        <h5 class="fw-bold mb-1">Talla y peso de los alumnos</h5>
        <p class="text-muted mb-3">Talla en centímetros y peso en kilos. Los alumnos también pueden llenarlos desde su panel.</p>
        @if ($secciones->isEmpty())
            <div class="alert alert-warning mb-0">No tienes secciones de Educación Física asignadas.</div>
        @else
            <form method="GET" action="{{ route('medidas.index') }}" class="mb-3">
                <select name="seccion_id" class="form-select" style="max-width:360px;" onchange="this.form.submit()">
                    @foreach ($secciones as $s)<option value="{{ $s->id }}" @selected($seccion?->id === $s->id)>{{ $s->grado?->nombre }} {{ $s->nombre }}</option>@endforeach
                </select>
            </form>
            <form method="POST" action="{{ route('medidas.guardar') }}">
                @csrf
                <input type="hidden" name="seccion_id" value="{{ $seccion->id }}">
                <div class="table-responsive">
                    <table class="md">
                        <thead><tr><th>#</th><th>Alumno</th><th>Talla (cm)</th><th>Peso (kg)</th><th>Actualizado</th></tr></thead>
                        <tbody>
                        @forelse ($alumnos as $i => $a)
                            <tr>
                                <td>{{ $i + 1 }}</td>
                                <td>{{ $a->apellidos }}, {{ $a->nombres }}</td>
                                <td><input type="number" class="form-control form-control-sm" min="50" max="230" step="1" name="medidas[{{ $a->id }}][talla]" value="{{ old("medidas.{$a->id}.talla", $a->talla_cm) }}"></td>
                                <td><input type="number" class="form-control form-control-sm" min="8" max="200" step="0.1" name="medidas[{{ $a->id }}][peso]" value="{{ old("medidas.{$a->id}.peso", $a->peso_kg) }}"></td>
                                <td class="text-muted small">{{ $a->medidas_fecha ? \Illuminate\Support\Carbon::parse($a->medidas_fecha)->format('d/m/Y') : '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-muted">Esta sección no tiene alumnos matriculados.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($alumnos->isNotEmpty())<button type="submit" class="btn btn-primary mt-3">Guardar talla y peso</button>@endif
            </form>
        @endif
    </div>
@endsection
