@extends('layouts.mantis')

@section('title', 'Directorio de docentes | R.A.S')
@section('page-title', 'Directorio de docentes')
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

    @if ($administra)
        <div class="rx-card">
            <h5>Designar docentes por nivel</h5>
            <p class="text-muted mb-2">Los alumnos ven solo a los docentes designados para su nivel.</p>
            <form method="POST" action="{{ route('directorio.store') }}" class="row g-2">
                @csrf
                <div class="col-md-5"><label class="small fw-semibold">Docentes (con Ctrl se eligen varios)</label><select name="docentes[]" class="form-select" multiple size="8" required>@foreach ($docentes as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach</select></div>
                <div class="col-md-7">
                    <label class="small fw-semibold">Nivel</label><select name="nivel" class="form-select">@foreach (\App\Models\GrupoWhatsapp::NIVELES as $n)<option>{{ $n }}</option>@endforeach</select>
                    <label class="small fw-semibold mt-2">Curso o cargo (al agregar uno solo)</label><input name="detalle" class="form-control" maxlength="150" placeholder="Ej. Tutor de 1ro A · Matemática">
                    <label class="small fw-semibold mt-2">Teléfono visible para alumnos (opcional)</label><input name="telefono" class="form-control" maxlength="30">
                    <button class="btn btn-primary mt-3">Agregar al directorio</button>
                </div>
            </form>
        </div>
    @endif
    @forelse ($porNivel as $nivel => $lista)
        <h5 class="mt-3 mb-0">{{ $nivel }}</h5>
        <div class="rx-grid">
            @foreach ($lista as $e)
                <div class="rx-item p-3 d-flex gap-3 align-items-start">
                    @include('layouts.partials.avatar', ['usuario' => $e->usuario, 'size' => 52])
                    <div>
                        <strong>{{ $e->usuario?->name }}</strong>
                        @if ($e->detalle)<div class="small text-muted">{{ $e->detalle }}</div>@endif
                        @if ($e->telefono)<div class="small"><a href="tel:{{ $e->telefono }}">{{ $e->telefono }}</a></div>@endif
                        @if ($administra)
                            <form method="POST" action="{{ route('directorio.destroy', $e) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-link text-danger p-0">Quitar</button></form>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @empty
        <div class="rx-card text-muted">Todavía no hay docentes en el directorio.</div>
    @endforelse
@endsection
