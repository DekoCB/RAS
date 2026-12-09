@extends('layouts.mantis')

@section('title', 'Mis cursos | Estudiante')
@section('page-title', 'Mis cursos')
@section('body-class', 'role-estudiante')

@push('styles')
    <link rel="stylesheet" href="{{ url('css/secretaria-dashboard.css') }}">
    <link rel="stylesheet" href="{{ url('css/estudiante-modules.css') }}">
    <style>
        .mc-head { background: linear-gradient(135deg, #223299, #1c297d); color: #fff; border-radius: 18px; padding: 22px 28px; margin-bottom: 22px; box-shadow: 0 10px 30px rgba(29, 43, 133, .3); }
        .mc-head h4 { margin: 0 0 4px; font-weight: 800; color: #fff; }
        .mc-head p { margin: 0; color: #cfd6ff; }
        .mc-pills { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 12px; }
        .mc-pills span { background: rgba(255, 255, 255, .15); border-radius: 999px; padding: 5px 14px; font-weight: 700; font-size: .85rem; }
        .mc-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 16px; }
        .mc-card { display: flex; flex-direction: column; gap: 6px; background: #fff; border: 1px solid #e3e7f5; border-radius: 16px; padding: 20px; text-decoration: none; color: #0f1742; box-shadow: 0 6px 20px rgba(17, 26, 82, .07); transition: transform .2s, box-shadow .2s, border-color .2s; }
        .mc-card:hover { transform: translateY(-4px); box-shadow: 0 14px 32px rgba(17, 26, 82, .16); border-color: #fc0000; }
        .mc-card i { width: 38px; height: 38px; display: grid; place-items: center; border-radius: 12px; background: #eef1fb; color: #1d2a7a; margin-bottom: 6px; }
        .mc-card b { font-size: 1.05rem; }
        .mc-card small { color: #5b6182; }
        .mc-card span { margin-top: 8px; font-weight: 800; font-size: .82rem; color: #fc0000; }
        html[data-bs-theme="dark"] .mc-card { background: #141b4a; border-color: #2a3380; color: #fff; } html[data-bs-theme="dark"] .mc-card small { color: #b9c2ee; } html[data-bs-theme="dark"] .mc-card i { background: #1d2670; color: #fff; }
    </style>
@endpush

@section('sidebar')
    @include('estudiante.partials.sidebar')
@endsection

@section('content')
<div class="mc-head">
    <h4>Mis cursos {{ $anio?->nombre }}</h4>
    @if ($matricula)
        <p>Estos son los cursos en los que estás matriculado. Entra a uno para ver tu registro de notas.</p>
        <div class="mc-pills">
            <span>{{ $matricula->grado->nivel }}</span>
            <span>{{ $matricula->grado->nombre }}</span>
            <span>Sección {{ $matricula->seccion->nombre }}</span>
        </div>
    @else
        <p>No tienes una matrícula activa en el año {{ $anio?->nombre }}.</p>
    @endif
</div>

<div class="mc-grid">
    @forelse ($cursos as $c)
        <a class="mc-card" href="{{ route('estudiante.cursos.show', $c->id) }}">
            <i data-feather="book-open"></i>
            <b>{{ $c->nombre }}</b>
            <small>{{ $c->docente ? 'Docente: ' . $c->docente : 'Docente por asignar' }}</small>
            <span>Ver mi registro →</span>
        </a>
    @empty
        @if ($matricula)<p class="text-muted">Tu sección aún no tiene cursos asignados.</p>@endif
    @endforelse
</div>
@endsection
