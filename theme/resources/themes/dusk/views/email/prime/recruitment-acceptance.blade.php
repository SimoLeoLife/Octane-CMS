<!doctype html>
<html lang="de" xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="x-apple-disable-message-reformatting">
    <title>{{ $subjectLine }}</title>
    <style>
        body, table, td, a { -webkit-text-size-adjust:100%; -ms-text-size-adjust:100%; }
        table, td { mso-table-lspace:0pt; mso-table-rspace:0pt; }
        img { -ms-interpolation-mode:bicubic; border:0; outline:none; text-decoration:none; }
        table { border-collapse:collapse; }
        a[x-apple-data-detectors] { color:inherit !important; text-decoration:none !important; }
        @media only screen and (max-width: 900px) {
            .mail-shell { width:100% !important; max-width:100% !important; border-radius:0 !important; }
            .hero-image { width:100% !important; height:auto !important; }
            .content-pad { padding-left:28px !important; padding-right:28px !important; }
        }
        @media only screen and (max-width: 620px) {
            .outer-pad { padding:0 !important; }
            .content-pad { padding-left:20px !important; padding-right:20px !important; }
            .headline { font-size:31px !important; line-height:37px !important; letter-spacing:-0.5px !important; }
            .lead { font-size:17px !important; line-height:25px !important; }
            .body-copy { font-size:16px !important; line-height:27px !important; }
            .status-image-cell { display:block !important; width:100% !important; padding:20px 20px 0 20px !important; text-align:left !important; }
            .status-copy-cell { display:block !important; width:100% !important; padding:18px 20px 22px 20px !important; }
            .status-image { width:132px !important; }
            .status-title-cell, .status-pill-cell { display:block !important; width:100% !important; text-align:left !important; }
            .status-pill-cell { padding-top:10px !important; }
            .status-value { font-size:15px !important; white-space:normal !important; word-break:break-word !important; }
            .step-image-cell { display:block !important; width:100% !important; padding:18px 18px 0 18px !important; text-align:left !important; }
            .step-copy-cell { display:block !important; width:100% !important; padding:14px 18px 22px 18px !important; }
            .step-image { width:190px !important; max-width:100% !important; }
            .closing-left, .closing-copy, .closing-right { display:block !important; width:100% !important; text-align:center !important; }
            .closing-left { padding:18px 20px 0 20px !important; }
            .closing-copy { padding:16px 24px 18px 24px !important; }
            .closing-right { padding:0 20px 18px 20px !important; }
            .closing-left img, .closing-right img { margin:0 auto !important; }
            .cta { display:block !important; width:auto !important; }
        }
    </style>
</head>
<body style="margin:0;padding:0;background:#06100b;color:#ffffff;">
<div style="display:none;max-height:0;overflow:hidden;opacity:0;color:transparent;">
    Deine Bewerbung bei Habbo wurde angenommen – hier findest du alle nächsten Schritte.
</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;background:#06100b;border-collapse:collapse;">
    <tr>
        <td class="outer-pad" align="center" style="padding:30px 16px 48px 16px;">
            <table role="presentation" width="860" cellpadding="0" cellspacing="0" border="0" class="mail-shell" style="width:860px;max-width:860px;border-collapse:separate;background:#08130e;border:1px solid #2a4b31;border-radius:26px;overflow:hidden;">
                <tr>
                    <td style="padding:0;background:#040b08;">
                        <img src="{{ $heroUrl }}" width="860" alt="Habbo Hotel – Bewerbung angenommen" class="hero-image" style="display:block;width:100%;max-width:860px;height:auto;border:0;">
                    </td>
                </tr>

                <tr>
                    <td class="content-pad" style="padding:38px 52px 16px 52px;font-family:Arial,Helvetica,sans-serif;">
                        <div style="font-size:13px;line-height:18px;font-weight:800;letter-spacing:1.4px;color:#9df145;text-transform:uppercase;">Gründungsphase · Teamaufbau</div>
                        <div class="headline" style="padding-top:13px;font-size:44px;line-height:50px;font-weight:900;color:#ffffff;letter-spacing:-1.2px;">Willkommen im<br>Habbo-Team, <span style="color:#9df145;">{{ $applicantName }}</span>!</div>
                        <div class="lead" style="padding-top:18px;font-size:21px;line-height:30px;font-weight:800;color:#9df145;">Deine Bewerbung für die Position „{{ $positionName }}“ wurde erfolgreich angenommen.</div>
                        <div class="body-copy" style="padding-top:30px;font-size:18px;line-height:31px;color:#d8e4dc;">Hallo {{ $applicantName }},</div>
                        <div class="body-copy" style="padding-top:12px;font-size:18px;line-height:31px;color:#d8e4dc;">vielen Dank für deine Bewerbung und dein Interesse, Teil von Habbo zu werden. Nach Prüfung deiner Angaben freuen wir uns, dir mitteilen zu können, dass wir dich für die Position <strong style="color:#9df145;">{{ $positionName }}</strong> in unser Projekt aufnehmen möchten.</div>
                        <div class="body-copy" style="padding-top:12px;font-size:18px;line-height:31px;color:#d8e4dc;">Gerade in der Gründungsphase ist es uns wichtig, motivierte Menschen an Bord zu holen, die Verantwortung übernehmen und gemeinsam mit uns etwas Besonderes aufbauen wollen. Deine Bewerbung hat uns überzeugt – und wir freuen uns darauf, den nächsten Schritt mit dir zu gehen.</div>
                    </td>
                </tr>

                <tr>
                    <td class="content-pad" style="padding:18px 52px 0 52px;">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;border-collapse:separate;background:#0d1b14;border:1px solid #31563a;border-radius:20px;overflow:hidden;">
                            <tr>
                                <td width="205" class="status-image-cell" valign="middle" align="center" style="padding:26px 14px 26px 24px;">
                                    <img src="{{ asset('assets/images/email/recruitment/acceptance-status.png') }}" width="176" alt="Bewerbung angenommen" class="status-image" style="display:block;width:176px;max-width:100%;height:auto;border:0;">
                                </td>
                                <td class="status-copy-cell" valign="middle" style="padding:26px 30px 26px 10px;font-family:Arial,Helvetica,sans-serif;">
                                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;border-collapse:collapse;">
                                        <tr>
                                            <td class="status-title-cell" style="padding-bottom:17px;font-size:23px;line-height:29px;font-weight:900;color:#ffffff;">Status deiner Bewerbung</td>
                                            <td class="status-pill-cell" align="right" style="padding-bottom:17px;"><span style="display:inline-block;padding:10px 16px;border:1px solid #4f9032;border-radius:999px;background:#193f1b;color:#d5ffad;font-size:14px;line-height:16px;font-family:Arial,Helvetica,sans-serif;font-weight:800;white-space:nowrap;">✓ Angenommen</span></td>
                                        </tr>
                                        <tr><td colspan="2" style="height:1px;background:#31563a;font-size:0;line-height:0;">&nbsp;</td></tr>
                                        <tr>
                                            <td style="padding-top:16px;font-size:12px;line-height:18px;font-weight:800;letter-spacing:1px;color:#92a795;text-transform:uppercase;">Position</td>
                                            <td align="right" class="status-value" style="padding-top:16px;font-size:18px;line-height:23px;font-weight:800;color:#ffffff;white-space:nowrap;">{{ $positionName }}</td>
                                        </tr>
                                        <tr>
                                            <td style="padding-top:12px;font-size:12px;line-height:18px;font-weight:800;letter-spacing:1px;color:#92a795;text-transform:uppercase;">Referenz</td>
                                            <td align="right" class="status-value" style="padding-top:12px;font-size:18px;line-height:23px;font-weight:800;color:#9df145;white-space:nowrap;word-break:normal;">{{ $reference !== '' ? $reference : '—' }}</td>
                                        </tr>
                                        <tr>
                                            <td style="padding-top:12px;font-size:12px;line-height:18px;font-weight:800;letter-spacing:1px;color:#92a795;text-transform:uppercase;">Eingereicht am</td>
                                            <td align="right" class="status-value" style="padding-top:12px;font-size:18px;line-height:23px;font-weight:800;color:#ffffff;white-space:nowrap;">{{ $submittedAt }}</td>
                                        </tr>
                                    </table>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>

                <tr>
                    <td align="center" class="content-pad" style="padding:38px 52px 18px 52px;font-family:Arial,Helvetica,sans-serif;">
                        <div style="font-size:29px;line-height:35px;font-weight:900;color:#ffffff;">So geht es jetzt weiter</div>
                        <div style="padding-top:8px;font-size:15px;letter-spacing:9px;color:#789367;">◆◆◆</div>
                    </td>
                </tr>

                <tr>
                    <td class="content-pad" style="padding:0 52px 0 52px;">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;border-collapse:separate;background:#0d1b14;border:1px solid #31563a;border-radius:18px;overflow:hidden;">
                            <tr>
                                <td width="230" class="step-image-cell" valign="middle" align="center" style="padding:18px 18px 18px 22px;">
                                    <img src="{{ asset('assets/images/email/recruitment/acceptance-step-contact.png') }}" width="200" alt="Kontaktaufnahme" class="step-image" style="display:block;width:200px;max-width:100%;height:auto;border:0;">
                                </td>
                                <td class="step-copy-cell" valign="middle" style="padding:24px 30px 24px 8px;font-family:Arial,Helvetica,sans-serif;">
                                    <div style="font-size:13px;line-height:18px;font-weight:800;color:#9df145;text-transform:uppercase;letter-spacing:1px;">Schritt 1</div>
                                    <div style="padding-top:6px;font-size:25px;line-height:31px;font-weight:900;color:#ffffff;">Kontaktaufnahme</div>
                                    <div style="padding-top:9px;font-size:16px;line-height:26px;color:#afbeb4;">Unser Team meldet sich zeitnah bei dir und stimmt die nächsten Schritte persönlich mit dir ab.</div>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr><td style="height:14px;font-size:0;line-height:0;">&nbsp;</td></tr>
                <tr>
                    <td class="content-pad" style="padding:0 52px 0 52px;">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;border-collapse:separate;background:#0d1b14;border:1px solid #31563a;border-radius:18px;overflow:hidden;">
                            <tr>
                                <td width="230" class="step-image-cell" valign="middle" align="center" style="padding:18px 18px 18px 22px;">
                                    <img src="{{ asset('assets/images/email/recruitment/acceptance-step-intro.png') }}" width="200" alt="Einführung und Abstimmung" class="step-image" style="display:block;width:200px;max-width:100%;height:auto;border:0;">
                                </td>
                                <td class="step-copy-cell" valign="middle" style="padding:24px 30px 24px 8px;font-family:Arial,Helvetica,sans-serif;">
                                    <div style="font-size:13px;line-height:18px;font-weight:800;color:#9df145;text-transform:uppercase;letter-spacing:1px;">Schritt 2</div>
                                    <div style="padding-top:6px;font-size:25px;line-height:31px;font-weight:900;color:#ffffff;">Einführung &amp; Abstimmung</div>
                                    <div style="padding-top:9px;font-size:16px;line-height:26px;color:#afbeb4;">Du erhältst alle wichtigen Informationen für deinen Einstieg und lernst deinen künftigen Aufgabenbereich kennen.</div>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr><td style="height:14px;font-size:0;line-height:0;">&nbsp;</td></tr>
                <tr>
                    <td class="content-pad" style="padding:0 52px 0 52px;">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;border-collapse:separate;background:#0d1b14;border:1px solid #31563a;border-radius:18px;overflow:hidden;">
                            <tr>
                                <td width="230" class="step-image-cell" valign="middle" align="center" style="padding:18px 18px 18px 22px;">
                                    <img src="{{ asset('assets/images/email/recruitment/acceptance-step-start.png') }}" width="210" alt="Start bei Habbo" class="step-image" style="display:block;width:210px;max-width:100%;height:auto;border:0;">
                                </td>
                                <td class="step-copy-cell" valign="middle" style="padding:24px 30px 24px 8px;font-family:Arial,Helvetica,sans-serif;">
                                    <div style="font-size:13px;line-height:18px;font-weight:800;color:#9df145;text-transform:uppercase;letter-spacing:1px;">Schritt 3</div>
                                    <div style="padding-top:6px;font-size:25px;line-height:31px;font-weight:900;color:#ffffff;">Start bei Habbo</div>
                                    <div style="padding-top:9px;font-size:16px;line-height:26px;color:#afbeb4;">Sobald alles abgestimmt ist, wirst du Teil des weiteren Aufbaus von Habbo und kannst in deiner neuen Rolle starten.</div>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>

                <tr>
                    <td align="center" class="content-pad" style="padding:34px 52px 0 52px;font-family:Arial,Helvetica,sans-serif;">
                        <a href="{{ $foundingUrl }}" class="cta" style="display:inline-block;padding:18px 38px;border-radius:13px;background:#91ed3b;color:#10200f!important;text-decoration:none;font-size:21px;line-height:25px;font-weight:900;border:1px solid #c7ff96;">Zur Gründungsseite →</a>
                        <div style="padding-top:15px;font-size:15px;line-height:23px;color:#92a396;">Bei Rückfragen kannst du jederzeit auf diese E-Mail antworten.</div>
                    </td>
                </tr>

                <tr>
                    <td class="content-pad" style="padding:30px 52px 0 52px;">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;background:#0d1b14;border:1px solid #31563a;border-radius:20px;overflow:hidden;">
                            <tr>
                                <td width="185" class="closing-left" valign="bottom" align="center" style="padding:18px 4px 0 18px;">
                                    <img src="{{ asset('assets/images/email/recruitment/acceptance-closing-staff.png') }}" width="170" alt="Habbo Team" style="display:block;width:170px;max-width:100%;height:auto;border:0;">
                                </td>
                                <td class="closing-copy" valign="middle" style="padding:26px 18px;font-family:Arial,Helvetica,sans-serif;">
                                    <div style="font-size:19px;line-height:30px;color:#d8e4dc;">Vielen Dank für dein Vertrauen in Habbo.<br>Wir freuen uns, dich an Bord zu haben.</div>
                                    <div style="padding-top:13px;font-size:20px;line-height:26px;font-weight:900;color:#9df145;">Dein Habbo-Team</div>
                                </td>
                                <td width="205" class="closing-right" valign="bottom" align="right" style="padding:18px 18px 0 4px;">
                                    <img src="{{ asset('assets/images/email/recruitment/acceptance-closing-room.png') }}" width="190" alt="Habbo Lounge" style="display:block;width:190px;max-width:100%;height:auto;border:0;">
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>

                <tr>
                    <td align="center" class="content-pad" style="padding:30px 52px 34px 52px;font-family:Arial,Helvetica,sans-serif;border-top:1px solid #213d2a;">
                        <div style="font-size:13px;line-height:21px;color:#819386;">Diese Nachricht wurde an dich gesendet, weil du dich im Habbo-Gründungsportal beworben hast.</div>
                        <div style="padding-top:7px;font-size:14px;line-height:21px;font-weight:800;color:#9df145;">Habbo · Gründungsportal{{ $reference !== '' ? ' · Referenz '.$reference : '' }}</div>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
