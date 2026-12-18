@extends('layouts.mantis')

@section('title', 'Citaciones | Estudiante')
@section('page-title', 'Citaciones')
@section('body-class', 'role-estudiante')

@push('styles')
    <link rel="stylesheet" href="{{ url('css/secretaria-dashboard.css') }}">
    <link rel="stylesheet" href="{{ url('css/estudiante-modules.css') }}">
    <style>
        .ci-list { display: grid; gap: 14px; }
        .ci-item { background: #fff; border: 1.5px solid rgba(0,0,0,.07); border-radius: 16px; padding: 16px 20px; box-shadow: 0 4px 16px rgba(0,0,0,.05); display: flex; gap: 16px; align-items: flex-start; flex-wrap: wrap; }
        .ci-date { flex: 0 0 64px; text-align: center; background: #0f1742; color: #fff; border-radius: 12px; padding: 8px 0; line-height: 1.1; }
        .ci-date b { display: block; font-size: 1.5rem; }
        .ci-date small { font-size: .68rem; text-transform: uppercase; letter-spacing: .06em; }
        .ci-body { flex: 1; min-width: 200px; }
        .ci-body h3 { margin: 0 0 4px; font-size: 1.02rem; font-weight: 800; color: #0f1742; }
        .ci-body p { margin: 4px 0; color: #3b4163; font-size: .9rem; }
        .ci-meta { font-size: .8rem; color: #6b7194; }
        .ci-pill { display: inline-block; padding: 2px 10px; border-radius: 999px; font-size: .7rem; font-weight: 800; color: #fff; background: var(--c); }
        .ci-btn { background: #e83222; color: #fff; border: 0; border-radius: 10px; padding: 8px 16px; font-weight: 700; font-size: .85rem; }
        .ci-btn:hover { background: #c42415; }
    </style>
@endpush

@section('sidebar')
    @include('estudiante.partials.sidebar')
@endsection

@section('content')
    @php
        $colores = ['pendiente' => '#f59e0b', 'confirmada' => '#1d2a7a', 'realizada' => '#16a34a', 'no_asistio' => '#e83222', 'cancelada' => '#6b7194'];
    @endphp
    <a class="est-back-link" href="{{ route('estudiante.dashboard') }}"><i data-feather="arrow-left"></i> Volver al panel</a>

    @if (session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif

    <div class="est-module-hero">
        <div class="est-module-hero__left">
            <div class="est-module-hero__icon"><i data-feather="user-check"></i></div>
            <div>
                <h1 class="est-module-hero__title">Mis citaciones</h1>
                <p class="est-module-hero__sub">Reuniones que tus docentes agendaron contigo o con tu apoderado.</p>
            </div>
        </div>
    </div>

    <div class="ci-list">
        @forelse ($citaciones as $c)
            <article class="ci-item">
                <div class="ci-date"><b>{{ $c->fecha->format('d') }}</b><small>{{ $c->fecha->translatedFormat('M Y') }}</small></div>
                <div class="ci-body">
                    <h3>{{ $c->motivo }}</h3>
                    <div class="ci-meta">
                        {{ ucfirst($c->fecha->translatedFormat('l')) }} a las {{ substr((string) $c->hora, 0, 5) }}
                        @if ($c->docente) · Docente: {{ $c->docente->name }}@endif
                        @if ($c->seccion) · {{ $c->seccion->grado?->nombre }} {{ $c->seccion->nombre }}@endif
                    </div>
                    @if ($c->detalle)<p>{{ $c->detalle }}</p>@endif
                    @if ($c->imagen)<a href="{{ route('citaciones.imagen', $c) }}" target="_blank"><img src="{{ route('citaciones.imagen', $c) }}" alt="Imagen de la citación" style="max-width:100%;max-height:240px;border-radius:12px;margin-top:6px;"></a>@endif
                    @if ($c->resultado)<p><strong>Resultado:</strong> {{ $c->resultado }}</p>@endif
                </div>
                <div class="text-end">
                    <span class="ci-pill" style="--c: {{ $colores[$c->estado] ?? '#6b7194' }}">{{ $c->etiquetaEstado() }}</span>
                    @if ($c->estado === 'pendiente')
                        <form method="POST" action="{{ route('estudiante.citaciones.confirmar', $c) }}" class="mt-2">
                            @csrf
                            <button class="ci-btn">Confirmar que estoy enterado</button>
                        </form>
                    @endif
                </div>
            </article>
        @empty
            <div class="est-section-card"><div class="est-empty" style="padding:30px;text-align:center;color:#6b7194;">No tienes citaciones registradas.</div></div>
        @endforelse
    </div>
@endsection
