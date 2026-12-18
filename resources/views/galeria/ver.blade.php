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
        <div class="d-flex justify-content-between flex-wrap gap-2">
            <div><a href="{{ route('galeria.index') }}">← Carpetas</a><h5 class="mb-0 mt-1">{{ $carpeta->nombre }}</h5><div class="text-muted small">{{ $carpeta->descripcion }}</div></div>
            @if ($puedeBorrarCarpeta)
                <form method="POST" action="{{ route('galeria.eliminar', $carpeta) }}" onsubmit="return confirm('¿Eliminar la carpeta y todas sus fotos?')">
                    @csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Eliminar carpeta</button>
                </form>
            @endif
        </div>
        <form method="POST" action="{{ route('galeria.subir', $carpeta) }}" enctype="multipart/form-data" class="d-flex flex-wrap gap-2 mt-3">
            @csrf
            <input type="file" name="fotos[]" class="form-control" style="max-width:380px" accept="image/png,image/jpeg,image/webp" multiple required>
            <button class="btn btn-primary">Subir fotos</button>
            <span class="small text-muted align-self-center">Hasta 20 a la vez, 8 MB cada una.</span>
        </form>
    </div>
    <div class="rx-grid">
        @forelse ($fotos as $f)
            <div class="rx-item">
                <a href="{{ route('galeria.foto', $f) }}" target="_blank"><img src="{{ route('galeria.foto', $f) }}" alt="Foto de {{ $carpeta->nombre }}" loading="lazy"></a>
                @if ($esDireccion || (int) $f->subido_por === (int) auth()->id())
                    <form method="POST" action="{{ route('galeria.foto.eliminar', $f) }}" class="rx-txt" onsubmit="return confirm('¿Eliminar esta foto?')">
                        @csrf @method('DELETE')<button class="btn btn-sm btn-link text-danger p-0">Eliminar</button>
                    </form>
                @endif
            </div>
        @empty
            <div class="text-muted">Esta carpeta aún no tiene fotos.</div>
        @endforelse
    </div>
@endsection
