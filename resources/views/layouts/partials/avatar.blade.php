@php
    /** Foto del usuario o, si no tiene, un circulo con su inicial. */
    $u = $usuario ?? auth()->user();
    $px = $size ?? 38;
    $inicial = strtoupper(mb_substr(trim($u?->name ?? 'U'), 0, 1));
@endphp
@if ($u?->avatar_path)
    <img src="{{ url('storage/' . ltrim($u->avatar_path, '/')) }}" alt="{{ $u->name }}" class="ras-avatar {{ $class ?? '' }}"
         style="width: {{ $px }}px; height: {{ $px }}px;" loading="lazy"
         onerror="this.replaceWith(Object.assign(document.createElement('span'), {className: 'ras-avatar ras-avatar--inicial {{ $class ?? '' }}', textContent: '{{ $inicial }}', style: 'width: {{ $px }}px; height: {{ $px }}px; font-size: {{ round($px * .42) }}px'}))">
@else
    <span class="ras-avatar ras-avatar--inicial {{ $class ?? '' }}" style="width: {{ $px }}px; height: {{ $px }}px; font-size: {{ round($px * .42) }}px;">{{ $inicial }}</span>
@endif
