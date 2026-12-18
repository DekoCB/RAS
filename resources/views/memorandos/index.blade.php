@extends('layouts.mantis')

@section('title', 'Memorandos | R.A.S')
@section('page-title', 'Memorandos')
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

    @if ($emite)
        <div class="rx-card">
            <h5>Nuevo memorando</h5>
            <form method="POST" action="{{ route('memorandos.store') }}" class="row g-2">
                @csrf
                <div class="col-md-7">
                    <label class="small fw-semibold">Asunto</label><input name="asunto" class="form-control" maxlength="200" value="{{ old('asunto') }}" required>
                    <label class="small fw-semibold mt-2">Texto</label><textarea name="cuerpo" rows="8" class="form-control" maxlength="5000" required>{{ old('cuerpo') }}</textarea>
                </div>
                <div class="col-md-5">
                    <label class="small fw-semibold">Para (con Ctrl se eligen varios)</label>
                    <select name="destinatarios[]" id="mmPara" class="form-select" multiple size="12" required>
                        @foreach ($personal as $grupo => $lista)
                            <optgroup label="{{ $grupo }}">@foreach ($lista as $p)<option value="{{ $p['clave'] }}">{{ $p['nombre'] }}{{ $p['user_id'] ? '' : ' (sin usuario: imprimir)' }}</option>@endforeach</optgroup>
                        @endforeach
                    </select>
                    <button type="button" class="btn btn-sm btn-link p-0" onclick="document.querySelectorAll('#mmPara option').forEach(function (o) { o.selected = true; })">Elegir a todo el personal</button>
                </div>
                <div class="col-12"><button class="btn btn-primary">Enviar memorando</button></div>
            </form>
        </div>
    @endif
    <div class="rx-card">
        @forelse ($memorandos as $m)
            <div class="border-bottom py-2 d-flex justify-content-between flex-wrap gap-2">
                <div>
                    <a href="{{ route('memorandos.show', $m) }}"><strong>{{ $m->numero }} · {{ $m->asunto }}</strong></a>
                    <div class="small text-muted">{{ $m->created_at->format('d/m/Y H:i') }} · {{ $m->creador?->name }}@if ($emite) · leído por {{ $m->destinatarios->whereNotNull('leido_at')->count() }} de {{ $m->destinatarios->count() }}@endif</div>
                </div>
                @if (! $emite && $m->destinatarios->where('user_id', auth()->id())->whereNull('leido_at')->isNotEmpty())<span class="badge bg-danger align-self-center">Nuevo</span>@endif
            </div>
        @empty
            <div class="text-muted">No hay memorandos.</div>
        @endforelse
        <div class="mt-2">{{ $memorandos->links() }}</div>
    </div>
@endsection
