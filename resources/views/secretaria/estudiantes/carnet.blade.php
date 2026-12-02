@php
    $codigoEstudiante = trim((string) ($estudiante->codigo ?? ''));
    if ($codigoEstudiante === '' || $codigoEstudiante === '-') {
        $codigoEstudiante = $estudiante->carnet_codigo
            ? trim((string) $estudiante->carnet_codigo)
            : 'ALU-' . str_pad((string) $estudiante->id, 5, '0', STR_PAD_LEFT);
    }
    $nombres   = trim((string) ($estudiante->nombres ?? ''));
    $apellidos = trim((string) ($estudiante->apellidos ?? ''));
    $grado     = $matricula?->grado?->nombre   ?? '-';
    $seccion   = $matricula?->seccion?->nombre ?? '-';
    $anio      = $matricula?->anioEscolar?->nombre ?? date('Y');
    $codigoQr  = $estudiante->carnet_codigo ?? $codigoEstudiante;
    $inicial   = strtoupper(mb_substr($nombres !== '' ? $nombres : 'E', 0, 1));
    $escudo    = url('images/logo-ras.png');
@endphp

<style>
    /* Plantilla de carnet de estudiante (tamano tarjeta CR80: 85.6 x 54 mm) */
    .cr-wrap { display: flex; flex-wrap: wrap; gap: 18px; justify-content: center; padding: 1rem; }
    .cr-card {
        width: 85.6mm; height: 54mm; border-radius: 3.5mm; overflow: hidden; position: relative;
        font-family: 'Segoe UI', Arial, sans-serif; background: #fff;
        box-shadow: 0 6px 20px rgba(15, 23, 66, .22); border: .2mm solid #cfd4ea;
        -webkit-print-color-adjust: exact; print-color-adjust: exact;
    }
    /* Frente */
    .cr-front__band {
        position: absolute; left: 0; top: 0; bottom: 0; width: 24mm;
        background: linear-gradient(170deg, #0f1742 0%, #1d2a7a 100%);
        display: flex; flex-direction: column; align-items: center; padding-top: 4mm; gap: 2mm;
    }
    .cr-front__band::after { content: ''; position: absolute; right: -.1mm; top: 0; bottom: 0; width: 1.6mm; background: #e83222; }
    .cr-front__logo { width: 17mm; height: 17mm; border-radius: 50%; background: #fff; padding: 1mm; object-fit: contain; }
    .cr-front__sigla { color: #fff; font-weight: 800; letter-spacing: .5mm; font-size: 3.4mm; }
    .cr-front__name { color: #cfd5f5; font-size: 1.8mm; text-align: center; line-height: 1.25; padding: 0 1.5mm; }
    .cr-front__main { position: absolute; left: 27mm; right: 3.5mm; top: 3mm; bottom: 3mm; display: flex; flex-direction: column; }
    .cr-front__tag { align-self: flex-start; background: #e83222; color: #fff; font-size: 2.2mm; font-weight: 800; letter-spacing: .4mm; padding: .6mm 2.4mm; border-radius: 10mm; }
    .cr-front__who { display: flex; gap: 2.6mm; margin-top: 2.2mm; align-items: center; }
    .cr-front__photo {
        width: 17mm; height: 21mm; border-radius: 1.6mm; background: #eef0fa; border: .3mm solid #cfd4ea;
        display: grid; place-items: center; color: #1d2a7a; font-size: 8mm; font-weight: 800; flex: 0 0 17mm;
    }
    .cr-front__ap { font-size: 3.1mm; font-weight: 800; color: #0f1742; line-height: 1.15; text-transform: uppercase; }
    .cr-front__no { font-size: 2.7mm; color: #161a33; margin-top: .8mm; line-height: 1.2; }
    .cr-front__meta { margin-top: auto; display: flex; justify-content: space-between; font-size: 2.2mm; color: #5b6182; border-top: .2mm solid #e3e6f3; padding-top: 1.2mm; }
    .cr-front__meta b { color: #0f1742; }
    /* Reverso */
    .cr-back { background: #fff; display: flex; }
    .cr-back__qr { width: 31mm; display: grid; place-items: center; background: #f4f5fb; border-right: .2mm solid #e3e6f3; }
    .cr-back__qr img { width: 25mm; height: 25mm; }
    .cr-back__info { flex: 1; padding: 3.4mm 4mm; display: flex; flex-direction: column; font-size: 2.3mm; color: #161a33; }
    .cr-back__title { font-weight: 800; color: #0f1742; font-size: 2.9mm; }
    .cr-back__code { margin-top: 1.4mm; font-family: 'Courier New', monospace; font-weight: 700; background: #eef0fa; padding: .7mm 1.6mm; border-radius: 1mm; display: inline-block; align-self: flex-start; font-size: 2.4mm; }
    .cr-back__txt { margin-top: 1.8mm; line-height: 1.35; color: #5b6182; }
    .cr-back__foot { margin-top: auto; height: 1.6mm; background: linear-gradient(90deg, #0f1742, #e83222); border-radius: 1mm; }
    @media print {
        @page { size: 90mm 60mm; margin: 2mm; }
        .cr-wrap { gap: 3mm; padding: 0; display: block; }
        .cr-card { box-shadow: none; margin-bottom: 3mm; page-break-inside: avoid; }
    }
</style>

<div class="cr-wrap">
    {{-- FRENTE --}}
    <div class="cr-card">
        <div class="cr-front__band">
            <img class="cr-front__logo" src="{{ $escudo }}" alt="R.A.S">
            <div class="cr-front__sigla">R.A.S</div>
            <div class="cr-front__name">Real American<br>School</div>
        </div>
        <div class="cr-front__main">
            <span class="cr-front__tag">ESTUDIANTE</span>
            <div class="cr-front__who">
                <div class="cr-front__photo">{{ $inicial }}</div>
                <div>
                    <div class="cr-front__ap">{{ $apellidos }}</div>
                    <div class="cr-front__no">{{ $nombres }}</div>
                    <div class="cr-front__no" style="margin-top:1.6mm;"><b>DNI:</b> {{ $estudiante->dni ?? '-' }}</div>
                </div>
            </div>
            <div class="cr-front__meta">
                <span><b>{{ $grado }}</b>@if ($seccion !== '-') · Secc. {{ $seccion }}@endif</span>
                <span>Año <b>{{ $anio }}</b></span>
            </div>
        </div>
    </div>

    {{-- REVERSO --}}
    <div class="cr-card cr-back">
        <div class="cr-back__qr">
            @if ($qr)
                <img src="{{ $qr }}" alt="QR del carnet">
            @else
                <span style="font-size:2.4mm;color:#9ca3af;">Sin QR</span>
            @endif
        </div>
        <div class="cr-back__info">
            <div class="cr-back__title">Carnet de identificación estudiantil</div>
            <span class="cr-back__code">{{ $codigoQr }}</span>
            <div class="cr-back__txt">
                Presenta este carnet en la entrada y salida del colegio. Es personal e intransferible.
                En caso de pérdida, comunícalo a Secretaría.
            </div>
            <div class="cr-back__foot"></div>
        </div>
    </div>
</div>
