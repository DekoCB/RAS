@extends('layouts.mantis')

@section('title', 'Comunicados | Estudiante')
@section('page-title', 'Comunicados')
@section('body-class', 'role-estudiante')

@push('styles')
    <link rel="stylesheet" href="{{ url('css/secretaria-dashboard.css') }}">
    <link rel="stylesheet" href="{{ url('css/estudiante-modules.css') }}">
    <style>
        .cm-list { display: grid; gap: 14px; }
        .cm-item { background: #fff; border: 1.5px solid rgba(0,0,0,.07); border-radius: 16px; padding: 18px 20px 16px; box-shadow: 0 4px 16px rgba(0,0,0,.05); border-left: 6px solid var(--c); }
        .cm-item__top { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; margin-bottom: 6px; }
        .cm-tag { background: var(--c); color: #fff; padding: 2px 10px; border-radius: 999px; font-size: .7rem; font-weight: 800; letter-spacing: .03em; }
        .cm-date { font-size: .78rem; color: #6b7194; }
        .cm-item h3 { margin: 0 0 6px; font-size: 1.05rem; font-weight: 800; color: #0f1742; }
        .cm-item p { margin: 0; color: #3b4163; white-space: pre-line; }
        .cm-fotos { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 10px; margin-top: 12px; }
        .cm-fotos img { width: 100%; max-height: 360px; object-fit: cover; border-radius: 12px; border: 1px solid rgba(0,0,0,.08); display: block; }
        .cm-event { margin-top: 10px; display: inline-flex; align-items: center; gap: 6px; background: #eef0fa; color: #1d2a7a; padding: 4px 12px; border-radius: 10px; font-weight: 700; font-size: .8rem; }
    </style>
@endpush

@section('sidebar')
    @include('estudiante.partials.sidebar')
@endsection

@section('content')
    <a class="est-back-link" href="{{ route('estudiante.dashboard') }}"><i data-feather="arrow-left"></i> Volver al panel</a>

    <div class="est-module-hero">
        <div class="est-module-hero__left">
            <div class="est-module-hero__icon"><i data-feather="bell"></i></div>
            <div>
                <h1 class="est-module-hero__title">Comunicados</h1>
                <p class="est-module-hero__sub">Avisos de la institución para estudiantes y familias.</p>
            </div>
        </div>
    </div>

    <div class="cm-list">
        @forelse ($comunicados as $c)
            <article class="cm-item" style="--c: {{ $c->colorTipo() }}">
                <div class="cm-item__top">
                    <span class="cm-tag">{{ $c->etiquetaTipo() }}</span>
                    @if ($c->importante)<span class="cm-tag" style="--c:#f59e0b">Importante</span>@endif
                    <span class="cm-date">Publicado el {{ $c->created_at->translatedFormat('d \d\e F \d\e Y') }}</span>
                </div>
                <h3>{{ $c->titulo }}</h3>
                @if ($c->contenido)<p>{{ $c->contenido }}</p>@endif
                @if (! empty($c->imagenes))
                    <div class="cm-fotos">
                        @foreach ($c->imagenesUrl() as $url)
                            <a href="{{ $url }}" target="_blank" rel="noopener"><img src="{{ $url }}" alt="Imagen del comunicado" loading="lazy"></a>
                        @endforeach
                    </div>
                @endif
                @if ($c->horario())<div class="small text-muted">Hora: {{ $c->horario() }}</div>@endif
                @if ($c->fecha_evento)
                    <span class="cm-event"><i data-feather="calendar" style="width:14px;height:14px;"></i>
                        {{ $c->fecha_evento->translatedFormat('l j \d\e F') }}@if ($c->fecha_fin && !$c->fecha_fin->isSameDay($c->fecha_evento)) al {{ $c->fecha_fin->translatedFormat('j \d\e F') }}@endif
                    </span>
                @endif
            </article>
        @empty
            <div class="est-section-card"><div class="est-empty" style="padding:30px;text-align:center;color:#6b7194;">No hay comunicados por ahora.</div></div>
        @endforelse
    </div>
    <div class="mt-3">{{ $comunicados->links() }}</div>
@endsection
