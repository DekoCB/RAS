@extends('layouts.mantis')

@section('title', 'Incidencias | Estudiante')
@section('page-title', 'Incidencias')
@section('body-class', 'role-estudiante')

@push('styles')
    <link rel="stylesheet" href="{{ url('css/secretaria-dashboard.css') }}">
    <link rel="stylesheet" href="{{ url('css/estudiante-modules.css') }}">
    <style>
        .in-list { display: grid; gap: 14px; }
        .in-item { background: #fff; border: 1.5px solid rgba(0,0,0,.07); border-radius: 16px; padding: 16px 20px; box-shadow: 0 4px 16px rgba(0,0,0,.05); border-left: 6px solid var(--c); }
        .in-top { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; margin-bottom: 8px; }
        .in-tag { background: var(--c); color: #fff; padding: 2px 10px; border-radius: 999px; font-size: .7rem; font-weight: 800; }
        .in-meta { font-size: .78rem; color: #6b7194; }
        .in-item p { margin: 0 0 8px; color: #161a33; }
        .in-seg { background: #f4f5fb; border-radius: 10px; padding: 8px 12px; font-size: .84rem; color: #3b4163; }
    </style>
@endpush

@section('sidebar')
    @include('estudiante.partials.sidebar')
@endsection

@section('content')
    <a class="est-back-link" href="{{ route('estudiante.dashboard') }}"><i data-feather="arrow-left"></i> Volver al panel</a>

    <div class="est-module-hero">
        <div class="est-module-hero__left">
            <div class="est-module-hero__icon"><i data-feather="alert-triangle"></i></div>
            <div>
                <h1 class="est-module-hero__title">Mis incidencias</h1>
                <p class="est-module-hero__sub">Reportes de conducta y disciplina registrados por docentes y personal.</p>
            </div>
        </div>
    </div>

    <div class="in-list">
        @forelse ($incidencias as $i)
            @php
                $grav = strtolower((string) $i->gravedad);
                $color = match (true) {
                    str_contains($grav, 'grave') && !str_contains($grav, 'leve') => '#e83222',
                    str_contains($grav, 'mod') || str_contains($grav, 'med') => '#f59e0b',
                    default => '#1d2a7a',
                };
            @endphp
            <article class="in-item" style="--c: {{ $color }}">
                <div class="in-top">
                    @if ($i->gravedad)<span class="in-tag">{{ ucfirst($i->gravedad) }}</span>@endif
                    @if ($i->tipo)<span class="in-tag" style="--c:#1d2a7a">{{ ucfirst($i->tipo) }}</span>@endif
                    <span class="in-tag" style="--c: {{ $i->estado === 'cerrada' ? '#16a34a' : '#6b7194' }}">{{ ucfirst(str_replace('_', ' ', $i->estado)) }}</span>
                    <span class="in-meta">{{ \Illuminate\Support\Carbon::parse($i->fecha_reporte)->translatedFormat('d \d\e F \d\e Y') }}
                        @if ($i->curso) · {{ $i->curso->nombre }}@endif
                        @if ($i->reportadoPor) · Reportado por {{ $i->reportadoPor->name }}@endif</span>
                </div>
                <p>{{ $i->descripcion }}</p>
                @if ($i->seguimiento)<div class="in-seg"><strong>Seguimiento:</strong> {{ $i->seguimiento }}</div>@endif
            </article>
        @empty
            <div class="est-section-card"><div class="est-empty" style="padding:30px;text-align:center;color:#6b7194;">
                <i data-feather="smile" style="width:28px;height:28px;"></i><br>¡Excelente! No tienes incidencias registradas.
            </div></div>
        @endforelse
    </div>
    @if (method_exists($incidencias, 'links'))<div class="mt-3">{{ $incidencias->links() }}</div>@endif
@endsection
