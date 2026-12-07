@php
    $codigoEstudiante = trim((string) ($estudiante->codigo ?? ''));
    if ($codigoEstudiante === '' || $codigoEstudiante === '-') {
        $codigoEstudiante = $estudiante->carnet_codigo
            ? trim((string) $estudiante->carnet_codigo)
            : 'ALU-' . str_pad((string) $estudiante->id, 5, '0', STR_PAD_LEFT);
    }
    $fotoUrl = $estudiante->user?->avatar_path ? url('storage/' . ltrim($estudiante->user->avatar_path, '/')) : null;
    $gradoTxt = trim(($matricula?->grado?->nombre ?? '') . ' ' . ($matricula?->seccion?->nombre ?? ''));
@endphp

<div class="carnet-zoom" style="display:flex; justify-content:center; padding:1rem;">
    <x-carnet tipo="Estudiante" color="#e83222" :apellidos="$estudiante->apellidos" :nombres="$estudiante->nombres" :foto="$fotoUrl"
              :lineas="[['DNI', $estudiante->dni], ['Grado', $gradoTxt ?: null], ['Código', $codigoEstudiante]]"
              :codigo="$estudiante->carnet_codigo ?? $codigoEstudiante" :qr="$qr ?? null"
              :anio="$matricula?->anioEscolar?->nombre" />
</div>
