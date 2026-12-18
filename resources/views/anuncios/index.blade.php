@extends('layouts.mantis')

@section('title', 'Noticias emergentes | R.A.S')
@section('page-title', 'Noticias emergentes')
@section('body-class', $perfil['body'])

@push('styles')
    <link rel="stylesheet" href="{{ url($perfil['css']) }}">
    <style>
        .rx-card { background: #fff; border: 1px solid #e3e7f5; border-radius: 16px; padding: 18px 20px; margin-top: 14px; box-shadow: 0 8px 22px rgba(17, 26, 82, .06); }
        .rx-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 14px; margin-top: 14px; }
        .rx-item { background: #fff; border: 1px solid #e3e7f5; border-radius: 14px; overflow: hidden; }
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
        <h5>Programar imagen</h5>
        <p class="text-muted mb-2">Aparecen al ingresar al sistema, pasando de una a otra. El tipo “Fondo del aviso de deudas” cambia solo la imagen: el monto y el número de deudas se calculan siempre.</p>
        <form method="POST" action="{{ route('anuncios.store') }}" enctype="multipart/form-data" class="row g-2">
            @csrf
            <div class="col-md-4"><label class="small fw-semibold">Título</label><input name="titulo" class="form-control" maxlength="150" value="{{ old('titulo') }}" required></div>
            <div class="col-md-4"><label class="small fw-semibold">Tipo</label><select name="tipo" class="form-select"><option value="anuncio">Noticia</option><option value="deuda">Fondo del aviso de deudas</option></select></div>
            <div class="col-md-4"><label class="small fw-semibold">Para</label><select name="publico" class="form-select">@foreach (\App\Models\Anuncio::PUBLICOS as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
            <div class="col-md-4"><label class="small fw-semibold">Imagen (vertical o cuadrada, hasta 8 MB)</label><input type="file" name="imagen" class="form-control" accept="image/png,image/jpeg,image/webp" required></div>
            <div class="col-md-2"><label class="small fw-semibold">Desde</label><input type="date" name="desde" class="form-control" value="{{ old('desde') }}"></div>
            <div class="col-md-2"><label class="small fw-semibold">Hasta</label><input type="date" name="hasta" class="form-control" value="{{ old('hasta') }}"></div>
            <div class="col-md-4"><label class="small fw-semibold">Enlace (opcional)</label><input type="url" name="enlace" class="form-control" maxlength="300" value="{{ old('enlace') }}"></div>
            <div class="col-12"><button class="btn btn-primary">Programar</button></div>
        </form>
    </div>
    <div class="rx-grid">
        @forelse ($anuncios as $a)
            <div class="rx-item">
                <img src="{{ route('anuncios.imagen', $a) }}" alt="{{ $a->titulo }}" style="width:100%;height:170px;object-fit:cover;" loading="lazy">
                <div class="p-3">
                    <strong>{{ $a->titulo }}</strong>
                    <div class="small text-muted">{{ $a->tipo === 'deuda' ? 'Fondo de deudas' : 'Noticia' }} · {{ \App\Models\Anuncio::PUBLICOS[$a->publico] ?? $a->publico }}</div>
                    <div class="small text-muted">{{ $a->desde?->format('d/m/Y') ?? 'Desde ya' }} – {{ $a->hasta?->format('d/m/Y') ?? 'sin fin' }}</div>
                    <div class="d-flex gap-2 mt-2">
                        <form method="POST" action="{{ route('anuncios.alternar', $a) }}">@csrf @method('PATCH')<button class="btn btn-sm {{ $a->activo ? 'btn-outline-success' : 'btn-outline-secondary' }}">{{ $a->activo ? 'Visible' : 'Oculto' }}</button></form>
                        <form method="POST" action="{{ route('anuncios.destroy', $a) }}" onsubmit="return confirm('¿Eliminar este anuncio?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Eliminar</button></form>
                    </div>
                </div>
            </div>
        @empty
            <div class="text-muted">Todavía no hay imágenes programadas.</div>
        @endforelse
    </div>
@endsection
