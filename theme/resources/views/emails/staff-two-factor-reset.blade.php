<!doctype html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Staff-2FA wurde zurückgesetzt</title>
</head>
<body style="margin:0;background:#f3f6f1;color:#172019;font-family:Arial,sans-serif">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="padding:32px 16px">
    <tr><td align="center">
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:620px;background:#fff;border:1px solid #dfe7dc;border-radius:18px;overflow:hidden">
            <tr><td style="padding:28px 32px;background:#18231c;color:#fff">
                <div style="font-size:12px;letter-spacing:2px;color:#9cdd54;font-weight:bold">HABBO PRIME SICHERHEIT</div>
                <h1 style="margin:10px 0 0;font-size:25px">Deine Staff-2FA wurde zurückgesetzt</h1>
            </td></tr>
            <tr><td style="padding:30px 32px;line-height:1.6">
                <p style="margin-top:0">Hallo {{ $target->username }},</p>
                <p>{{ $actorName }} hat deine bisherige Authenticator-Verbindung zurückgesetzt. Alle aktiven Website-Sitzungen wurden beendet und vorhandene Wiederherstellungscodes sind nicht mehr gültig.</p>
                <p><strong>Grund:</strong> {{ $reset->reason }}</p>
                <p>Öffne den folgenden sicheren Link, melde dich mit deinem Passwort an und richte anschließend einen neuen Authenticator ein:</p>
                <p style="margin:26px 0">
                    <a href="{{ $recoveryUrl }}" style="display:inline-block;padding:13px 20px;border-radius:9px;background:#78c52f;color:#10200c;text-decoration:none;font-weight:bold">Neue 2FA einrichten</a>
                </p>
                <p style="font-size:13px;color:#607064">Der Link ist bis {{ $reset->expires_at?->timezone(config('app.timezone'))->format('d.m.Y, H:i') }} Uhr gültig und kann nur vom betroffenen Konto verwendet werden.</p>
                <p style="font-size:13px;color:#607064">Wenn du diesen Reset nicht angefordert hast, informiere Damue sofort und ändere dein Passwort.</p>
            </td></tr>
        </table>
    </td></tr>
</table>
</body>
</html>
