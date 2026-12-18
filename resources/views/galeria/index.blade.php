@extends('layouts.mantis')

@section('title', 'Galería | R.A.S')
@section('page-title', 'Galería')
@section('body-class', $perfil['body'])

@push('styles')
    <link rel="stylesheet" href="{{ url($perfil['css']) }}">
    <style>
        .rx-card { background: #fff; border: 1px solid #e3e7f5; border-radius: 16px; padding: 18px 20px; margin-top: 14px; box-shadow: 0 8px 22px rgba(17, 26, 82, .06); }
        .rx-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(190px, 1fr)); gap: 14px; margin-top: 14px; }
        .rx-item { background: #fff; border: 1px solid #e3e7f5; border-radius: 14px; overflow: hidden; }
        .rx-item img { width: 100%; height: 150px; object-fit: cover; display: block; background: #eef1fb; }
        .rx-item .rx-txt { padding: 10px 12px; }
        .rx-vacio { height: 150px; display: flex; align-items: center; justify-content: center; background: #eef1fb; color: #6b7194; }
        html[data-bs-theme="dark"] .rx-card, html[data-bs-theme="dark"] .rx-item { background: #141b4a; border-color: #2a3380; }
    </style>
@endpush

@if ($perfil['sidebar'])
    @section('sidebar')
        @include($perfil['sidebar'])
    @endsection
@endif

@section('content')
    @if (session('status'))<div class="alert alert-success mt-2">{{ session('status') }}</div>@endif
    @if ($errors->any())<div class="alert alert-danger mt-2">{{ $errors->first() }}</div>@endif

    <div class="rx-card">
        <h5 class="mb-2">Nueva carpeta</h5>
        <form method="POST" action="{{ route('galeria.crear') }}" class="row g-2">
            @csrf
            <div class="col-md-4"><input name="nombre" class="form-control" placeholder="Nombre (ej. Aniversario 2026)" maxlength="120" required></div>
            <div class="col-md-6"><input name="descripcion" class="form-control" placeholder="Descripción (opcional)" maxlength="255"></div>
            <div class="col-md-2 d-grid"><button class="btn btn-primary">Crear carpeta</button></div>
        </form>
    </div>
    <div class="rx-grid">
        @forelse ($carpetas as $c)
            <a class="rx-item text-decoration-none" href="{{ route('galeria.ver', $c) }}">
                @if ($c->fotos->first())<img src="{{ route('galeria.foto', $c->fotos->first()) }}" alt="" loading="lazy">@else<div class="rx-vacio">Sin fotos</div>@endif
                <div class="rx-txt"><strong>{{ $c->nombre }}</strong>
                    <div class="small text-muted">{{ $c->fotos_count }} foto(s) · {{ $c->creador?->name }}</div></div>
            </a>
        @empty
            <div class="text-muted">Todavía no hay carpetas.</div>
        @endforelse
    </div>
@endsection
