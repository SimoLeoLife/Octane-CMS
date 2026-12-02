<x-app-layout>
    @push('title', 'Datenschutz - ' . setting('hotel_name', 'Habbo Hotel'))

    <style>
        .hubbo-legal-page {
            position: relative;
            /* v38.8.5.3: Abstand für feste Prime-Navigation */
            padding: 128px 0 72px;
            color: #e5f7ee;
        }

        .hubbo-legal-page__bg {
            position: fixed;
            inset: 0;
            pointer-events: none;
            background:
                radial-gradient(circle at top left, rgba(var(--prime-accent-rgb),.18), transparent 34%),
                radial-gradient(circle at top right, rgba(16, 185, 129, .12), transparent 30%),
                linear-gradient(180deg, rgba(2, 6, 23, .12), rgba(2, 6, 23, .72));
            z-index: -1;
        }

        .hubbo-legal-shell {
            width: min(1120px, calc(100% - 32px));
            margin: 0 auto;
        }

        .hubbo-legal-hero {
            position: relative;
            overflow: hidden;
            border: 1px solid rgba(var(--prime-accent-rgb),.18);
            border-radius: 30px;
            padding: clamp(28px, 5vw, 54px);
            background:
                linear-gradient(135deg, rgba(8, 47, 73, .55), rgba(6, 78, 59, .38)),
                rgba(15, 23, 42, .88);
            box-shadow: 0 24px 80px rgba(0, 0, 0, .34);
        }

        .hubbo-legal-hero::after {
            content: "";
            position: absolute;
            right: -80px;
            top: -80px;
            width: 260px;
            height: 260px;
            border-radius: 999px;
            background: rgba(var(--prime-accent-rgb),.16);
            filter: blur(2px);
        }

        .hubbo-legal-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            color: var(--prime-accent-hover);
            font-size: 12px;
            font-weight: 900;
            letter-spacing: .18em;
            text-transform: uppercase;
        }

        .hubbo-legal-eyebrow span {
            width: 10px;
            height: 10px;
            border-radius: 999px;
            background: var(--prime-accent-strong);
            box-shadow: 0 0 22px rgba(var(--prime-accent-rgb),.9);
        }

        .hubbo-legal-hero h1 {
            margin: 18px 0 12px;
            max-width: 760px;
            color: #fff;
            font-size: clamp(38px, 7vw, 74px);
            line-height: .95;
            font-weight: 950;
            letter-spacing: -.06em;
        }

        .hubbo-legal-hero h1 strong {
            color: var(--prime-accent-strong);
            font-weight: inherit;
        }

        .hubbo-legal-hero p {
            max-width: 820px;
            color: rgba(226, 232, 240, .82);
            font-size: 16px;
            line-height: 1.75;
        }

        .hubbo-legal-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 24px;
        }

        .hubbo-legal-meta span,
        .hubbo-legal-meta a {
            display: inline-flex;
            align-items: center;
            min-height: 38px;
            padding: 0 14px;
            border: 1px solid rgba(var(--prime-accent-rgb),.18);
            border-radius: 999px;
            background: rgba(15, 23, 42, .62);
            color: var(--prime-accent-hover);
            font-size: 13px;
            font-weight: 800;
            text-decoration: none;
        }

        .hubbo-legal-layout {
            display: grid;
            grid-template-columns: minmax(0, 280px) minmax(0, 1fr);
            gap: 22px;
            margin-top: 24px;
            align-items: start;
        }

        .hubbo-legal-nav,
        .hubbo-legal-card {
            border: 1px solid rgba(148, 163, 184, .14);
            border-radius: 24px;
            background: rgba(15, 23, 42, .82);
            box-shadow: 0 18px 60px rgba(0, 0, 0, .24);
            backdrop-filter: blur(18px);
        }

        .hubbo-legal-nav {
            position: sticky;
            top: 132px;
            padding: 18px;
        }

        .hubbo-legal-nav strong {
            display: block;
            margin-bottom: 12px;
            color: #fff;
            font-size: 14px;
            letter-spacing: .08em;
            text-transform: uppercase;
        }

        .hubbo-legal-nav a {
            display: block;
            padding: 11px 12px;
            border-radius: 14px;
            color: rgba(226, 232, 240, .76);
            text-decoration: none;
            font-size: 14px;
            font-weight: 700;
        }

        .hubbo-legal-nav a:hover {
            background: rgba(var(--prime-accent-rgb),.10);
            color: var(--prime-accent-hover);
        }

        .hubbo-legal-stack {
            display: grid;
            gap: 16px;
        }

        .hubbo-legal-card {
            padding: clamp(20px, 3vw, 32px);
        }

        .hubbo-legal-card h2 {
            margin: 0 0 14px;
            color: #fff;
            font-size: clamp(24px, 3vw, 34px);
            font-weight: 950;
            letter-spacing: -.04em;
        }

        .hubbo-legal-card h3 {
            margin: 24px 0 10px;
            color: var(--prime-accent-hover);
            font-size: 18px;
            font-weight: 900;
        }

        .hubbo-legal-card p,
        .hubbo-legal-card li {
            color: rgba(226, 232, 240, .80);
            line-height: 1.75;
            font-size: 15px;
        }

        .hubbo-legal-card ul {
            margin: 12px 0 0 20px;
            padding: 0;
        }

        .hubbo-legal-note {
            border: 1px solid rgba(250, 204, 21, .24);
            border-radius: 18px;
            padding: 16px;
            background: rgba(250, 204, 21, .08);
            color: #fde68a !important;
            font-weight: 700;
        }

        .hubbo-legal-contact {
            display: grid;
            gap: 10px;
            margin-top: 10px;
        }

        .hubbo-legal-contact div {
            padding: 14px 16px;
            border-radius: 16px;
            background: rgba(2, 6, 23, .35);
            color: rgba(226, 232, 240, .84);
        }

        .hubbo-legal-card,
        .hubbo-legal-hero {
            scroll-margin-top: 148px;
        }


        /*
         * Habbo Prime v38.8.5.4 – Privacy Navigator Hardfix
         * Nur Datenschutz: stärkerer Abstand zur festen Prime-Navigation.
         * Impressum bleibt unverändert, da es bereits korrekt sitzt.
         */
        .hubbo-privacy-page {
            padding-top: 178px !important;
        }

        .hubbo-privacy-page .hubbo-legal-nav {
            position: static !important;
            top: auto !important;
        }

        .hubbo-privacy-page .hubbo-legal-card,
        .hubbo-privacy-page .hubbo-legal-hero {
            scroll-margin-top: 196px;
        }


        /*
         * Habbo Prime v38.8.5.5 – Legal Pages Prime Visual Alignment
         * Hintergrund und Farbwelt an Regelwerk/Bewerbungsportal/Community angleichen.
         */
        .hubbo-legal-page {
            color: #f7fbf4;
        }

        .hubbo-legal-page__bg {
            z-index: -3 !important;
            background:
                linear-gradient(180deg, rgba(4, 13, 9, .78), rgba(2, 7, 5, .96) 72%, rgba(1, 4, 3, .98)),
                radial-gradient(circle at 16% 8%, rgba(var(--prime-accent-rgb),.18), transparent 34%),
                radial-gradient(circle at 82% 12%, rgba(var(--prime-accent-rgb),.18), transparent 36%),
                url('/assets/images/dusk/background_image.png') center top / cover fixed no-repeat !important;
            filter: saturate(.78);
        }

        .hubbo-legal-page__bg::after {
            content: "";
            position: absolute;
            inset: 0;
            background:
                linear-gradient(90deg, rgba(0, 0, 0, .40), rgba(0, 0, 0, .08) 42%, rgba(0, 0, 0, .50)),
                radial-gradient(circle at 50% 0%, rgba(var(--prime-accent-rgb),.08), transparent 38%);
            opacity: .96;
        }

        .hubbo-legal-hero {
            border-color: rgba(var(--prime-accent-rgb),.15) !important;
            background:
                radial-gradient(circle at 16% 14%, rgba(var(--prime-accent-rgb),.16), transparent 36%),
                linear-gradient(135deg, rgba(13, 27, 16, .94), rgba(5, 12, 7, .92)) !important;
            box-shadow: 0 38px 120px rgba(0, 0, 0, .48), inset 0 1px rgba(255, 255, 255, .035);
        }

        .hubbo-legal-hero::after {
            background: rgba(var(--prime-accent-rgb),.12) !important;
        }

        .hubbo-legal-eyebrow {
            color: var(--prime-accent-hover) !important;
        }

        .hubbo-legal-eyebrow span {
            background: var(--prime-accent) !important;
            box-shadow: 0 0 18px rgba(var(--prime-accent-rgb),.85) !important;
        }

        .hubbo-legal-hero h1 strong,
        .hubbo-legal-card h3 {
            color: var(--prime-accent) !important;
        }

        .hubbo-legal-hero p,
        .hubbo-legal-card p,
        .hubbo-legal-card li {
            color: rgba(223, 232, 221, .82) !important;
        }

        .hubbo-legal-meta span,
        .hubbo-legal-meta a,
        .hubbo-legal-nav,
        .hubbo-legal-card {
            border-color: rgba(var(--prime-accent-rgb),.14) !important;
            background:
                linear-gradient(180deg, rgba(18, 25, 21, .88), rgba(9, 17, 11, .88)) !important;
            box-shadow: 0 34px 88px rgba(0, 0, 0, .34), inset 0 1px rgba(255, 255, 255, .045);
        }

        .hubbo-legal-meta span,
        .hubbo-legal-meta a {
            color: var(--prime-accent-hover) !important;
        }

        .hubbo-legal-nav strong,
        .hubbo-legal-card h2 {
            color: #ffffff !important;
        }

        .hubbo-legal-nav a {
            color: #aeb8af !important;
        }

        .hubbo-legal-nav a:hover {
            background: rgba(var(--prime-accent-rgb),.095) !important;
            color: #f7fff4 !important;
        }

        .hubbo-legal-contact div {
            background: rgba(5, 12, 7, .58) !important;
            border: 1px solid rgba(var(--prime-accent-rgb),.08);
            color: rgba(223, 232, 221, .86) !important;
        }

        .hubbo-legal-note {
            border-color: rgba(var(--prime-accent-rgb),.22) !important;
            background: rgba(var(--prime-accent-rgb),.075) !important;
            color: var(--prime-accent-hover) !important;
        }

        @media (max-width: 900px) {
            .hubbo-privacy-page {
                padding-top: 144px !important;
            }
        }

        @media (max-width: 900px) {
            .hubbo-legal-layout {
                grid-template-columns: 1fr;
            }

            .hubbo-legal-nav {
                position: static;
            }
        }
    </style>

    <section class="hubbo-legal-page hubbo-privacy-page">
        <div class="hubbo-legal-page__bg"></div>

        <div class="hubbo-legal-shell">
            <header class="hubbo-legal-hero">
                <span class="hubbo-legal-eyebrow"><span></span> Datenschutz</span>
                <h1>Deine Daten. <br><strong>Klar erklärt.</strong></h1>
                <p>
                    Diese Datenschutzerklärung informiert dich darüber, welche personenbezogenen Daten beim Besuch und bei der Nutzung
                    von {{ setting('hotel_name', 'Habbo Hotel') }} verarbeitet werden können. Die Inhalte sind als Projekt-Muster vorbereitet
                    und müssen vor Livebetrieb mit den tatsächlich eingesetzten Diensten, Cookies, Analyse-Tools und Betreiberangaben abgeglichen werden.
                </p>
                <div class="hubbo-legal-meta">
                    <span>Stand: {{ now()->format('d.m.Y') }}</span>
                    <span>URL: /privacy</span>
                    <a href="{{ url('/impressum') }}">Zum Impressum</a>
                </div>
            </header>

            <div class="hubbo-legal-layout">
                <aside class="hubbo-legal-nav">
                    <strong>Inhalt</strong>
                    <a href="#verantwortlicher">1. Verantwortlicher</a>
                    <a href="#daten">2. Verarbeitete Daten</a>
                    <a href="#konto">3. Konto & Hotelnutzung</a>
                    <a href="#cookies">4. Cookies & Sicherheit</a>
                    <a href="#discord">5. Discord & externe Dienste</a>
                    <a href="#rechte">6. Deine Rechte</a>
                    <a href="#kontakt">7. Kontakt</a>
                </aside>

                <div class="hubbo-legal-stack">
                    <article id="verantwortlicher" class="hubbo-legal-card">
                        <h2>1. Verantwortlicher</h2>
                        <p class="hubbo-legal-note">
                            Platzhalter: Bitte hier vor Veröffentlichung die echten Betreiberangaben eintragen. Verwende keine erfundenen
                            Namen, Anschriften oder E-Mail-Adressen auf einer öffentlichen Website.
                        </p>
                        <div class="hubbo-legal-contact">
                            <div><strong>Projekt:</strong> {{ setting('hotel_name', 'Habbo Hotel') }}</div>
                            <div><strong>Betreiber:</strong> [Betreibername eintragen]</div>
                            <div><strong>Anschrift:</strong> [ladungsfähige Anschrift eintragen]</div>
                            <div><strong>E-Mail:</strong> [Kontakt-E-Mail eintragen]</div>
                        </div>
                    </article>

                    <article id="daten" class="hubbo-legal-card">
                        <h2>2. Welche Daten verarbeitet werden können</h2>
                        <p>
                            Beim Besuch der Website können technische Daten verarbeitet werden, damit die Seite angezeigt, geschützt und betrieben werden kann.
                            Dazu können insbesondere IP-Adresse, Datum und Uhrzeit des Zugriffs, Browsertyp, Betriebssystem, Referrer-URL und aufgerufene Seiten gehören.
                        </p>
                        <h3>Server-Logdaten</h3>
                        <p>
                            Server-Logdaten dienen der technischen Auslieferung, Stabilität, Fehleranalyse und Sicherheit der Website.
                            Eine Zusammenführung mit anderen Daten findet nur statt, wenn dies zur Aufklärung von Missbrauch oder technischen Störungen erforderlich ist.
                        </p>
                    </article>

                    <article id="konto" class="hubbo-legal-card">
                        <h2>3. Registrierung, Konto und Hotelnutzung</h2>
                        <p>
                            Bei der Registrierung und Nutzung können je nach Funktion Benutzername, Passwort-Hash, E-Mail-Adresse, Avatar-/Look-Daten,
                            Sicherheitsinformationen, Einstellungen, Benachrichtigungen, Support-Tickets, Bewerbungen, Freundes-/Community-Aktivitäten
                            und spielbezogene Daten verarbeitet werden.
                        </p>
                        <ul>
                            <li>Kontoerstellung und Login</li>
                            <li>Anzeige von Profil, Avatar, Online-Status und Community-Funktionen</li>
                            <li>Support, Tickets, Regelwerk- und Sicherheitsverwaltung</li>
                            <li>Schutz vor Missbrauch, Betrug, Spam und Regelverstößen</li>
                            <li>Benachrichtigungen per Website, E-Mail oder Discord, sofern aktiviert</li>
                        </ul>
                    </article>

                    <article id="cookies" class="hubbo-legal-card">
                        <h2>4. Cookies, Sessions und Sicherheitsfunktionen</h2>
                        <p>
                            Die Website kann technisch notwendige Cookies und Session-Speicherungen verwenden, etwa für Login, Sprache,
                            Sicherheit, CSRF-Schutz, Captcha-Prüfung und Seiteneinstellungen. Ohne diese Funktionen kann die Website eventuell
                            nicht vollständig genutzt werden.
                        </p>
                        <p>
                            Sollte das Projekt Analyse-, Marketing- oder Trackingdienste einsetzen, müssen diese vor Veröffentlichung konkret ergänzt
                            und gegebenenfalls über ein Consent-System gesteuert werden.
                        </p>
                    </article>

                    <article id="discord" class="hubbo-legal-card">
                        <h2>5. Discord, E-Mail und externe Dienste</h2>
                        <p>
                            Wenn du externe Verbindungen wie Discord-Benachrichtigungen oder E-Mail-Bestätigungen nutzt, können die dafür notwendigen Daten
                            an die jeweiligen Dienste übermittelt werden. Das betrifft beispielsweise Discord-IDs, Zustellstatus, E-Mail-Adressen oder
                            Sicherheits-/Bestätigungstokens.
                        </p>
                        <p>
                            Externe Dienste müssen in der finalen Datenschutzerklärung einzeln aufgeführt werden, sobald klar ist, welche Dienste im Livebetrieb
                            tatsächlich aktiv sind.
                        </p>
                    </article>

                    <article id="rechte" class="hubbo-legal-card">
                        <h2>6. Deine Datenschutzrechte</h2>
                        <p>
                            Du kannst im Rahmen der gesetzlichen Voraussetzungen Auskunft, Berichtigung, Löschung, Einschränkung der Verarbeitung,
                            Datenübertragbarkeit sowie Widerspruch gegen bestimmte Verarbeitungen verlangen. Außerdem kannst du eine erteilte Einwilligung
                            mit Wirkung für die Zukunft widerrufen.
                        </p>
                        <p>
                            Zusätzlich besteht grundsätzlich das Recht, sich bei einer zuständigen Datenschutzaufsichtsbehörde zu beschweren.
                        </p>
                    </article>

                    <article id="kontakt" class="hubbo-legal-card">
                        <h2>7. Kontakt zum Datenschutz</h2>
                        <p>
                            Datenschutzanfragen sendest du bitte an:
                        </p>
                        <div class="hubbo-legal-contact">
                            <div><strong>E-Mail:</strong> [Datenschutz-E-Mail eintragen]</div>
                            <div><strong>Betreff:</strong> Datenschutzanfrage {{ setting('hotel_name', 'Habbo Hotel') }}</div>
                        </div>
                        <p class="hubbo-legal-note">
                            Diese Seite ist eine technische Vorlage für Habbo Prime und ersetzt keine rechtliche Prüfung.
                        </p>
                    </article>
                </div>
            </div>
        </div>
    </section>
</x-app-layout>
