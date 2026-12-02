<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <div>
        <h4 class="mb-0">{{ $user->name }}</h4>
        <small class="text-muted">{{ $user->hasRole('Auxiliar') ? 'Auxiliar' : 'Docente' }} · usuario {{ $user->dni }}</small>
    </div>
    <div class="btn-group">
        <a class="btn btn-sm {{ $activa === 'ficha' ? 'btn-primary' : 'btn-outline-primary' }}" href="{{ route('director.personal.ficha', $user) }}">Ficha</a>
        <a class="btn btn-sm {{ $activa === 'asistencias' ? 'btn-primary' : 'btn-outline-primary' }}" href="{{ route('director.personal.asistencias', $user) }}">Asistencias</a>
        <a class="btn btn-sm {{ $activa === 'pagos' ? 'btn-primary' : 'btn-outline-primary' }}" href="{{ route('director.personal.pagos', $user) }}">Pagos y adelantos</a>
        <a class="btn btn-sm btn-outline-secondary" href="{{ route('director.personal.index') }}">Volver al listado</a>
    </div>
</div>
