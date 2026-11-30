@php
    $mapa = [
        'en_cola' => ['En cola', '#8a6d1d', '#fff4d6'], 'enviado' => ['Enviado', '#1f5f8b', '#e1f0fb'],
        'entregado' => ['Entregado', '#1f6b3a', '#e0f4e6'], 'leido' => ['Leído', '#0e6b5c', '#d3f5ec'],
        'fallido' => ['Fallido', '#9b2c2c', '#fde2e2'], 'rebotado' => ['Rebotado', '#9b2c2c', '#fde2e2'],
        'cancelado' => ['Cancelado', '#5f6b62', '#ecefed'], 'recibido' => ['Recibido', '#5f6b62', '#ecefed'],
    ];
    [$txt, $col, $bg] = $mapa[$estado] ?? [$estado, '#5f6b62', '#ecefed'];
@endphp
<span class="badge-estado" style="color:{{ $col }};background:{{ $bg }};">{{ $txt }}</span>
