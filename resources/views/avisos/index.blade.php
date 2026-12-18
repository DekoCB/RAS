@extends('layouts.mantis')

@section('title', 'Comunicados | R.A.S')
@section('page-title', 'Comunicados recibidos')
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
    @foreach (\App\Services\Cumpleanos::deHoy() as $p)
        <div class="av-card" style="--c:#c0157a"><h5>🎂 Hoy es cumpleaños de {{ $p->nombre }}</h5><div class="av-meta">{{ $p->cargo }}</div></div>
    @endforeach
    @forelse ($comunicados as $c)
        <a class="av-card" href="{{ route('avisos.show', $c->id) }}" style="--c: {{ $c->colorTipo() }}">
            <span class="av-tag">{{ $c->etiquetaTipo() }}</span>
            @unless ($leidos->has($c->id))<span class="av-tag av-nuevo">Nuevo</span>@endunless
            <h5>{{ $c->titulo }}</h5>
            <div class="av-meta">
                Publicado el {{ $c->created_at->format('d/m/Y H:i') }} @if ($c->creador) por {{ $c->creador->name }} @endif · Para: {{ \App\Models\Comunicado::DESTINATARIOS[$c->destinatarios] ?? $c->destinatarios }}
                @if (! empty($c->imagenes)) · {{ count($c->imagenes) }} imagen(es) @endif
            </div>
        </a>
    @empty
        <div class="av-card" style="--c:#c9cfee">No hay comunicados por ahora.</div>
    @endforelse
    <div class="mt-3">{{ $comunicados->links() }}</div>
@endsection
