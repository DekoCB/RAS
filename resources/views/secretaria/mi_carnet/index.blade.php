@extends('layouts.mantis')

@section('title', 'Mi Carnet | Secretaria')
@section('page-title', 'Mi Carnet')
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
        @php $fotoUrl = $user->avatar_path ? url('storage/' . ltrim($user->avatar_path, '/')) : null; @endphp
        <x-carnet tipo="Secretaría" color="#1f2e8e" :apellidos="$user->name" nombres="" :foto="$fotoUrl"
                  :lineas="[['Usuario', $user->dni], ['Cargo', 'Secretaría']]"
                  :codigo="$user->carnet_codigo" />
    </div>
@endsection
