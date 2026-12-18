<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Memorando {{ $memo->numero }}</title>
    <style>
        body { font-family: Arial, sans-serif; background: #eef1fb; margin: 0; color: #111; }
        .hoja { max-width: 760px; margin: 20px auto; background: #fff; padding: 48px 56px; box-shadow: 0 8px 30px rgba(0,0,0,.12); }
        h1 { font-size: 1.15rem; text-align: center; margin: 0 0 4px; }
        .sub { text-align: center; color: #555; margin: 0 0 28px; }
        dl { display: grid; grid-template-columns: 90px 1fr; gap: 6px; border-bottom: 2px solid #0b1644; padding-bottom: 16px; }
        dt { font-weight: 700; } dd { margin: 0; }
        .cuerpo { white-space: pre-line; line-height: 1.6; min-height: 220px; }
        .firmas { margin-top: 70px; display: flex; justify-content: space-between; gap: 40px; }
        .firmas div { flex: 1; border-top: 1px solid #111; text-align: center; padding-top: 6px; font-size: .85rem; }
        .barra { max-width: 760px; margin: 16px auto 0; display: flex; justify-content: space-between; padding: 0 8px; }
        .barra a, .barra button { background: #0b1644; color: #fff; border: 0; border-radius: 8px; padding: 9px 18px; text-decoration: none; cursor: pointer; }
        table { width: 100%; border-collapse: collapse; font-size: .85rem; margin-top: 30px; }
        td, th { border-bottom: 1px solid #ddd; padding: 6px; text-align: left; }
        @media (max-width: 600px) { .hoja { padding: 24px 18px; } }
        @media print { body { background: #fff; } .barra, .lectura { display: none; } .hoja { box-shadow: none; margin: 0; padding: 0; } }
    </style>
</head>
<body>
    <div class="barra"><a href="{{ route('memorandos.index') }}">← Volver</a><button type="button" onclick="window.print()">Imprimir</button></div>
    <div class="hoja">
        <h1>MEMORANDO {{ $memo->numero }}</h1>
        <p class="sub">Real American School · Juliaca</p>
        <dl>
            <dt>De:</dt><dd>{{ $memo->creador?->name }}</dd>
            <dt>Para:</dt><dd>{{ $emite ? $memo->destinatarios->pluck('nombre')->implode(', ') : auth()->user()->name }}</dd>
            <dt>Asunto:</dt><dd>{{ $memo->asunto }}</dd>
            <dt>Fecha:</dt><dd>{{ $memo->created_at->format('d/m/Y') }}</dd>
        </dl>
        <div class="cuerpo">{{ $memo->cuerpo }}</div>
        <div class="firmas"><div>Firma de quien emite</div><div>Recibido (firma y fecha)</div></div>
        @if ($emite)
            <table class="lectura">
                <tr><th>Destinatario</th><th>Leído en el sistema</th></tr>
                @foreach ($memo->destinatarios as $d)<tr><td>{{ $d->nombre }}</td><td>{{ $d->leido_at ? \Illuminate\Support\Carbon::parse($d->leido_at)->format('d/m/Y H:i') : ($d->user_id ? 'Pendiente' : 'Sin usuario') }}</td></tr>@endforeach
            </table>
        @endif
    </div>
</body>
</html>
