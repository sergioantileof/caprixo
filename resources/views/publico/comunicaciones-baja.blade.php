<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Baja de comunicaciones · Caprixo</title>
    <style>
        body{margin:0;font-family:system-ui,-apple-system,Segoe UI,Roboto,sans-serif;background:#f4f7f4;color:#243329;display:flex;min-height:100vh;align-items:center;justify-content:center;padding:16px}
        main{background:#fff;max-width:440px;width:100%;border-radius:14px;padding:32px 28px;box-shadow:0 4px 18px rgba(0,0,0,.08);text-align:center}
        h1{font-size:1.4rem;margin:0 0 10px} p{line-height:1.5;margin:0 0 8px} a{color:#2e7d4f}
    </style>
</head>
<body>
<main>
    <h1>Listo, {{ $nombre }}</h1>
    <p>Ya no recibirás más mensajes comerciales de Caprixo por este canal.</p>
    <p style="color:#6b7a70;font-size:.9rem">Seguirás recibiendo avisos indispensables sobre tus pedidos. Si fue un error, escríbenos a contacto@caprixo.cl.</p>
    <p><a href="{{ url('/') }}">Volver a caprixo.cl</a></p>
</main>
</body>
</html>
