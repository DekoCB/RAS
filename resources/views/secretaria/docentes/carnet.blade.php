@extends('layouts.mantis')

@section('title', 'Carnet Docente | Secretaria')
@section('page-title', 'Carnet Docente')
@section('body-class', 'role-secretaria')

@push('styles')
    <link rel="stylesheet" href="{{ url('css/secretaria-dashboard.css') }}">
    <style>
        .carnet-pagina { display: flex; justify-content: center; padding: 8px 0 24px; }
        @media print {
            @page { size: 54mm 86mm; margin: 0; }
            body, .pc-container, .pc-content { background: #fff !important; margin: 0 !important; padding: 0 !important; }
            .no-print, .pc-sidebar, .pc-header, .page-header, .pc-footer { display: none !important; }
            .carnet-pagina { padding: 0; display: block; }
            .ras-carnet { border-radius: 0; border: 0; }
        }
    </style>
@endpush

@section('sidebar')
    @include('secretaria.partials.sidebar')
@endsection

@section('content')
    <div class="d-flex justify-content-end mb-3 no-print">
        <button class="btn btn-outline-secondary" onclick="window.print()">Imprimir carnet</button>
    </div>
    <div class="carnet-pagina carnet-zoom">
        @php $fotoUrl = $docente->user?->avatar_path ? url('storage/' . ltrim($docente->user->avatar_path, '/')) : null; @endphp
        <x-carnet tipo="Docente" color="#059669" :apellidos="$docente->apellidos" :nombres="$docente->nombres" :foto="$fotoUrl"
                  :lineas="[['DNI', $docente->dni], ['Código', $docente->codigo], ['Área', $docente->especialidad]]"
                  :codigo="$docente->carnet_codigo" />
    </div>
@endsection
