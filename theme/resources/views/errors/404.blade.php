<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, follow">
    <title>Seite nicht gefunden · {{ config('app.name', 'Habbo Hotel') }}</title>
    <style>
        :root{color-scheme:dark;font-family:Inter,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif}
        *{box-sizing:border-box}body{min-height:100vh;margin:0;display:grid;place-items:center;padding:24px;color:#f5faf2;background:radial-gradient(circle at 18% 15%,rgba(142,219,50,.16),transparent 33%),linear-gradient(145deg,#071009,#020503)}
        main{width:min(100%,680px);padding:42px;text-align:center;border:1px solid rgba(142,219,50,.2);border-radius:28px;background:rgba(10,22,13,.9);box-shadow:0 34px 100px rgba(0,0,0,.48)}
        .code{display:inline-grid;place-items:center;width:92px;height:92px;border-radius:26px;color:#071005;background:linear-gradient(145deg,#b7ff61,#78cf29);font-size:31px;font-weight:950;box-shadow:0 18px 45px rgba(142,219,50,.2)}
        h1{margin:25px 0 12px;font-size:clamp(34px,7vw,58px);line-height:.98;letter-spacing:-.05em}p{margin:0 auto;max-width:520px;color:#b8c5b5;line-height:1.65}
        nav{display:flex;flex-wrap:wrap;justify-content:center;gap:11px;margin-top:28px}a{min-height:48px;display:inline-flex;align-items:center;justify-content:center;padding:0 18px;border:1px solid rgba(255,255,255,.1);border-radius:14px;color:#edf6e8;text-decoration:none;font-size:13px;font-weight:850;background:rgba(255,255,255,.045)}a:first-child{border-color:transparent;color:#071005;background:linear-gradient(145deg,#b7ff61,#78cf29)}
        @media(max-width:520px){main{padding:32px 20px;border-radius:22px}nav a{width:100%}}
    </style>
</head>
<body>
    <main>
        <span class="code" aria-hidden="true">404</span>
        <h1>Diese Seite ist nicht hier.</h1>
        <p>Der Link ist möglicherweise veraltet oder die gesuchte Seite wurde verschoben. Über die Startseite oder das Hilfezentrum findest du sicher zurück.</p>
        <nav aria-label="Weiterführende Links">
            <a href="{{ url('/') }}">Zur Startseite</a>
            <a href="{{ url('/help-center') }}">Hilfezentrum öffnen</a>
        </nav>
    </main>
</body>
</html>
