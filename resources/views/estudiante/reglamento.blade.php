@extends('layouts.mantis')

@section('title', 'Reglamento | Estudiante')
@section('page-title', 'Reglamento')
@section('body-class', 'role-estudiante')

@push('styles')
    <link rel="stylesheet" href="{{ url('css/secretaria-dashboard.css') }}">
    <link rel="stylesheet" href="{{ url('css/estudiante-modules.css') }}">
    <style>
        .rg-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 16px; }
        .rg-doc { background: #fff; border: 1.5px solid rgba(0,0,0,.07); border-radius: 16px; padding: 18px; box-shadow: 0 4px 16px rgba(0,0,0,.05); display: flex; flex-direction: column; gap: 8px; }
        .rg-doc .ico { width: 44px; height: 44px; border-radius: 12px; background: #fdecea; color: #e83222; display: grid; place-items: center; }
        .rg-doc h3 { margin: 0; font-size: .98rem; font-weight: 800; color: #0f1742; }
        .rg-doc small { color: #6b7194; }
        .rg-doc a.btn-rg { margin-top: auto; text-align: center; background: #0f1742; color: #fff; border-radius: 10px; padding: 8px 14px; font-weight: 700; text-decoration: none; font-size: .85rem; }
        .rg-doc a.btn-rg:hover { background: #e83222; }
        .rg-box { background: #fff; border: 1.5px solid rgba(0,0,0,.07); border-radius: 16px; padding: 20px 22px; box-shadow: 0 4px 16px rgba(0,0,0,.05); margin-bottom: 18px; }
        .rg-box h3 { margin: 0 0 8px; font-size: 1rem; font-weight: 800; color: #0f1742; display: flex; align-items: center; gap: 8px; }
        .rg-box p { margin: 0; color: #3b4163; }
        .rg-two { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; }
        @media (max-width: 767px) { .rg-two { grid-template-columns: 1fr; } }
    </style>
@endpush

@section('sidebar')
    @include('estudiante.partials.sidebar')
@endsection

@section('content')
    <a class="est-back-link" href="{{ route('estudiante.dashboard') }}"><i data-feather="arrow-left"></i> Volver al panel</a>

    <div class="est-module-hero">
        <div class="est-module-hero__left">
            <div class="est-module-hero__icon"><i data-feather="book-open"></i></div>
            <div>
                <h1 class="est-module-hero__title">Reglamento y normas</h1>
                <p class="est-module-hero__sub">Documentos oficiales de la institución para estudiantes y familias.</p>
            </div>
        </div>
    </div>

    @if ($institucion && ($institucion->vision || $institucion->mision))
        <div class="rg-two">
            @if ($institucion->vision)
                <div class="rg-box"><h3><i data-feather="eye" style="width:18px;height:18px;color:#e83222;"></i> Visión</h3><p>{{ $institucion->vision }}</p></div>
            @endif
            @if ($institucion->mision)
                <div class="rg-box"><h3><i data-feather="target" style="width:18px;height:18px;color:#e83222;"></i> Misión</h3><p>{{ $institucion->mision }}</p></div>
            @endif
        </div>
    @endif

    <h5 class="mb-3" style="font-weight:800;color:#0f1742;">Documentos</h5>
    <div class="rg-grid">
        @forelse ($documentos as $d)
            <div class="rg-doc">
                <div class="ico"><i data-feather="file-text"></i></div>
                <h3>{{ $d->titulo }}</h3>
                <small>{{ $tipos[$d->tipo] ?? $d->tipo }}@if ($d->anio) · {{ $d->anio }}@endif @if ($d->nivel) · {{ $d->nivel }}@endif</small>
                <a class="btn-rg" href="{{ $d->url_publica }}" target="_blank" rel="noopener">Ver documento</a>
            </div>
        @empty
            <div class="est-section-card" style="grid-column:1/-1"><div class="est-empty" style="padding:30px;text-align:center;color:#6b7194;">
                Aún no hay documentos publicados. La institución los irá cargando aquí (reglamento interno, informativos y listas de útiles).
            </div></div>
        @endforelse
    </div>
@endsection
