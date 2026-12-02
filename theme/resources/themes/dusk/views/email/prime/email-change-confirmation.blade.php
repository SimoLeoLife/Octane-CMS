@php
    $brand = $hotelName ?? 'Habbo';
    $accent = '#94f43a';
    $emailParts = explode('@', (string) $newEmail, 2);
    $emailLocal = $emailParts[0] ?? (string) $newEmail;
    $emailDomain = $emailParts[1] ?? '';
    $emailDomainSafe = str_replace('.', '&#8203;.&#8203;', e($emailDomain));
@endphp
<!doctype html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <meta name="supported-color-schemes" content="light">
    <title>Neue E-Mail-Adresse bestätigen</title>
    <style>
        @media only screen and (max-width: 720px) {
            .hubbo-shell { padding: 18px 10px !important; }
            .hubbo-card { width: 100% !important; max-width: 100% !important; border-radius: 22px !important; }
            .hubbo-pad { padding-left: 22px !important; padding-right: 22px !important; }
            .hubbo-title { font-size: 31px !important; line-height: 1.08 !important; }
            .hubbo-button { display:block !important; text-align:center !important; }
            .hubbo-status { display:block !important; margin-top:14px !important; text-align:left !important; }
        }
    </style>
</head>
<body style="margin:0;padding:0;background:#e3eddf;font-family:Arial,Helvetica,sans-serif;color:#162016;-webkit-text-size-adjust:100%;text-size-adjust:100%;">
    <span style="display:none!important;visibility:hidden;opacity:0;color:transparent;height:0;width:0;overflow:hidden;mso-hide:all;">Bestätige deine neue {{ $brand }}-E-Mail-Adresse. Der Link ist {{ $expiresInMinutes }} Minuten gültig.</span>
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="width:100%;background:#e3eddf;margin:0;">
        <tr>
            <td align="center" class="hubbo-shell" style="padding:46px 16px;">
                <table role="presentation" width="680" cellspacing="0" cellpadding="0" border="0" class="hubbo-card" style="width:680px;max-width:680px;background:#ffffff;border-radius:32px;overflow:hidden;border:1px solid #d4e8cf;box-shadow:0 28px 80px rgba(16,43,15,.24);">
                    <tr>
                        <td style="background:#07130b;">
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background:radial-gradient(circle at 18% 8%,rgba(148,244,58,.26) 0,rgba(148,244,58,0) 34%),linear-gradient(135deg,#153b1a 0%,#07130b 52%,#113d14 100%);border-bottom:1px solid rgba(148,244,58,.18);">
                                <tr>
                                    <td class="hubbo-pad" style="padding:34px 42px 22px 42px;">
                                        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0">
                                            <tr>
                                                <td align="left" valign="middle">
                                                    @if(!empty($logoUrl))
                                                        <img src="{{ $logoUrl }}" width="142" alt="{{ $brand }}" style="display:block;width:142px;max-width:142px;height:auto;border:0;outline:none;text-decoration:none;filter:drop-shadow(0 8px 18px rgba(148,244,58,.18));">
                                                        <div style="margin-top:10px;font-size:11px;line-height:1.2;color:#b9ccb2;font-weight:800;letter-spacing:.25px;">Dein Konto. Deine Sicherheit.</div>
                                                    @else
                                                        <div style="font-size:28px;line-height:1;font-weight:900;color:#ffffff;letter-spacing:-.7px;">{{ $brand }}</div>
                                                        <div style="margin-top:10px;font-size:11px;line-height:1.2;color:#b9ccb2;font-weight:800;letter-spacing:.25px;">Dein Konto. Deine Sicherheit.</div>
                                                    @endif
                                                </td>
                                                <td align="right" valign="middle" class="hubbo-status" style="font-size:11px;line-height:1.2;text-transform:uppercase;letter-spacing:1px;font-weight:900;color:{{ $accent }};white-space:nowrap;">
                                                    Sicherheitsbestätigung
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="hubbo-pad" style="padding:18px 42px 46px 42px;">
                                        <div style="display:inline-block;padding:10px 14px;border-radius:999px;background:rgba(148,244,58,.15);border:1px solid rgba(148,244,58,.38);color:{{ $accent }};font-size:11px;font-weight:900;text-transform:uppercase;letter-spacing:.9px;">{{ $brand }} Prime Konto</div>
                                        <h1 class="hubbo-title" style="margin:22px 0 15px 0;font-size:42px;line-height:1.02;color:#ffffff;font-weight:900;letter-spacing:-1.5px;">Neue E-Mail-Adresse bestätigen</h1>
                                        <p style="margin:0;color:#dce8d7;font-size:16px;line-height:1.7;">Hallo {{ $username }},</p>
                                        <p style="margin:10px 0 0 0;color:#dce8d7;font-size:16px;line-height:1.7;">du hast angefordert, die E-Mail-Adresse deines {{ $brand }}-Kontos zu ändern. Bestätige die neue Adresse sicher über den Button unten.</p>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td class="hubbo-pad" style="background:#ffffff;padding:38px 42px 34px 42px;">
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0">
                                <tr>
                                    <td style="padding:0 0 26px 0;">
                                        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background:linear-gradient(135deg,#132113 0%,#203820 100%);border:1px solid #33552d;border-radius:24px;box-shadow:inset 0 1px 0 rgba(255,255,255,.08);">
                                            <tr>
                                                <td style="padding:22px 24px;">
                                                    <div style="font-size:12px;font-weight:900;text-transform:uppercase;letter-spacing:.9px;color:#94f43a;margin-bottom:9px;">Neue Adresse</div>
                                                    <div style="font-size:21px;line-height:1.35;font-weight:900;color:#ffffff;text-decoration:none;word-break:break-word;font-family:Arial,Helvetica,sans-serif;">
                                                        <span style="color:#ffffff;text-decoration:none;">{{ $emailLocal }}</span><span style="color:#ffffff;text-decoration:none;">&#8203;&#64;&#8203;</span><span style="color:#ffffff;text-decoration:none;">{!! $emailDomainSafe !!}</span>
                                                    </div>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                                <tr>
                                    <td align="center" style="padding:6px 0 32px 0;">
                                        <a href="{{ $confirmationUrl }}" class="hubbo-button" style="display:inline-block;background:linear-gradient(135deg,#c8ff72 0%,#5bd015 100%);color:#071107;text-decoration:none;font-size:17px;font-weight:900;padding:20px 42px;border-radius:20px;box-shadow:0 18px 38px rgba(89,202,19,.34);">E-Mail-Adresse bestätigen</a>
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding:22px;border-radius:22px;background:#f3f8ef;border:1px solid #dcebd6;">
                                        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0">
                                            <tr>
                                                <td width="46" valign="top" style="font-size:26px;line-height:1;padding-top:1px;">🔒</td>
                                                <td valign="top">
                                                    <div style="font-size:17px;font-weight:900;color:#142014;margin-bottom:6px;">Dieser Link ist {{ $expiresInMinutes }} Minuten gültig.</div>
                                                    <div style="font-size:14px;line-height:1.65;color:#5f6e5b;">Deine bisherige E-Mail-Adresse bleibt aktiv, bis die neue Adresse bestätigt wurde.</div>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding:28px 0 0 0;">
                                        <div style="font-size:13px;font-weight:900;text-transform:uppercase;letter-spacing:.6px;color:#5d6b57;margin-bottom:7px;">Button funktioniert nicht?</div>
                                        <div style="font-size:13px;line-height:1.6;color:#677362;margin-bottom:10px;">Kopiere diesen sicheren Ersatzlink manuell in deinen Browser.</div>
                                        <div style="padding:14px 15px;border-radius:16px;background:#f7faf5;border:1px solid #e1eadc;font-family:Consolas,Menlo,Monaco,'Courier New',monospace;font-size:11px;line-height:1.6;color:#315329;word-break:break-all;overflow-wrap:anywhere;">
                                            <a href="{{ $confirmationUrl }}" style="color:#315329;text-decoration:none;word-break:break-all;overflow-wrap:anywhere;">{{ $confirmationUrl }}</a>
                                        </div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td class="hubbo-pad" style="background:#f7fbf5;padding:30px 42px;border-top:1px solid #e1ebdc;">
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background:#ffffff;border:1px solid #dfeadc;border-radius:24px;box-shadow:0 12px 30px rgba(22,48,18,.06);">
                                <tr>
                                    <td style="padding:22px 24px;">
                                        <p style="margin:0 0 10px 0;font-size:16px;line-height:1.65;color:#52604e;"><strong style="color:#172217;font-size:17px;">Du warst das nicht?</strong></p>
                                        <p style="margin:0;font-size:15px;line-height:1.7;color:#52604e;">Ignoriere diese Nachricht. Deine bisherige E-Mail-Adresse bleibt unverändert. Prüfe zusätzlich dein Passwort und die Sicherheitszentrale.</p>
                                        <table role="presentation" cellspacing="0" cellpadding="0" border="0" style="margin-top:18px;">
                                            <tr>
                                                <td style="padding-right:10px;"><a href="{{ $securityUrl }}" style="font-size:13px;font-weight:900;color:#48a80f;text-decoration:none;">Sicherheitszentrale</a></td>
                                                <td style="color:#c8d3c2;">•</td>
                                                <td style="padding-left:10px;"><a href="{{ $supportUrl }}" style="font-size:13px;font-weight:900;color:#48a80f;text-decoration:none;">Hilfezentrum</a></td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td style="background:#07110b;padding:26px 42px;text-align:center;color:#7c8976;font-size:12px;line-height:1.7;">
                            Diese Nachricht wurde automatisch von {{ $brand }} gesendet. Bitte antworte nicht direkt auf diese E-Mail.<br>
                            © {{ now()->year }} {{ $brand }} — Dreaming is so easy!
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
