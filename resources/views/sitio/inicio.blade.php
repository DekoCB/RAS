@php
    $nombre = $institucion->nombre ?: 'R.A.S';
@endphp
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <script>try { if (window.top !== window.self) document.documentElement.classList.add('sw-embebido'); } catch (e) { document.documentElement.classList.add('sw-embebido'); }</script>

    <title>{{ $nombre }}{{ $institucion->ciudad ? ' | ' . $institucion->ciudad : '' }}</title>
    <meta name="description"
        content="{{ $institucion->lema ?: 'Educación integral con formación en valores.' }}">

    <link rel="icon" type="image/png" href="{{ url('images/favicon-ras.png') }}">
    <link rel="apple-touch-icon" href="{{ url('images/logo-ras.png') }}">

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link rel="stylesheet"
        href="https://fonts.bunny.net/css?family=montserrat:400,500,600,700,800|playfair+display:600,700,700i&display=swap">
    <link rel="stylesheet" href="{{ url('css/sitio.css') }}?v={{ filemtime(public_path('css/sitio.css')) }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter+Tight:wght@100..900&family=Caveat+Brush&family=Anton&display=swap">
    <link rel="stylesheet" href="{{ url('css/sitio-v2.css') }}?v={{ filemtime(public_path('css/sitio-v2.css')) }}">
    <link rel="stylesheet" href="{{ url('css/sitio-claro.css') }}?v={{ filemtime(public_path('css/sitio-claro.css')) }}">
</head>

<body class="sw">
    @include('sitio._colegio')
</body>
</html>
