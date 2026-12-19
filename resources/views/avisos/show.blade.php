@extends('layouts.mantis')

@section('title', $aviso->titulo . ' | R.A.S')
@section('page-title', 'Comunicado')
@section('body-class', $perfil['body'])

@push('styles')
    <link rel="stylesheet" href="{{ url($perfil['css']) }}">
    @include('avisos._estilos')
@endpush

@if ($perfil['sidebar'])
    @section('sidebar')
        @include($perfil['sidebar'])
    @endsection
@endif

@section('content')
    <a href="{{ route('avisos.index') }}" class="btn btn-outline-secondary mt-2">← Volver a comunicados</a>
    <article class="av-card" style="--c: {{ $aviso->colorTipo() }}">
        <span class="av-tag">{{ $aviso->etiquetaTipo() }}</span>
        <h5>{{ $aviso->titulo }}</h5>
        <div class="av-meta">
            Publicado el {{ $aviso->created_at->format('d/m/Y H:i') }} @if ($aviso->creador) por {{ $aviso->creador->name }} @endif
            @if ($aviso->horario()) · Hora: {{ $aviso->horario() }}@endif
            @if ($aviso->fecha_evento) · Fecha del evento: {{ $aviso->fecha_evento->format('d/m/Y') }}@if ($aviso->fecha_fin && ! $aviso->fecha_fin->isSameDay($aviso->fecha_evento)) al {{ $aviso->fecha_fin->format('d/m/Y') }}@endif @endif
        </div>
        @if ($aviso->contenido)<div class="av-texto">{{ $aviso->contenido }}</div>@endif
        @if (! empty($aviso->imagenes))
            <div class="av-fotos">
                @foreach ($aviso->imagenesUrl() as $url)<a href="{{ $url }}" target="_blank" rel="noopener"><img src="{{ $url }}" alt="Imagen del comunicado"></a>@endforeach
            </div>
        @endif
    </article>
@endsection
