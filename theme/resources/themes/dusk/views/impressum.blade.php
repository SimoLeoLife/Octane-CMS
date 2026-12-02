<x-app-layout>
    @push('title', 'Impressum - ' . setting('hotel_name', 'Habbo Hotel'))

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
                radial-gradient(circle at bottom right, rgba(16, 185, 129, .13), transparent 32%),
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
                linear-gradient(135deg, rgba(6, 78, 59, .48), rgba(15, 23, 42, .88)),
                rgba(15, 23, 42, .88);
            box-shadow: 0 24px 80px rgba(0, 0, 0, .34);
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

        .hubbo-legal-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(280px, 380px);
            gap: 22px;
            margin-top: 24px;
            align-items: start;
        }

        .hubbo-legal-card {
            border: 1px solid rgba(148, 163, 184, .14);
            border-radius: 24px;
            padding: clamp(20px, 3vw, 32px);
            background: rgba(15, 23, 42, .82);
            box-shadow: 0 18px 60px rgba(0, 0, 0, .24);
            backdrop-filter: blur(18px);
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

        .hubbo-legal-danger {
            border: 1px solid rgba(248, 113, 113, .24);
            border-radius: 18px;
            padding: 16px;
            background: rgba(127, 29, 29, .18);
            color: #fecaca !important;
            font-weight: 800;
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

        .hubbo-legal-side {
            position: sticky;
            top: 132px;
        }

        .hubbo-legal-card,
        .hubbo-legal-hero {
            scroll-margin-top: 148px;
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
            .hubbo-legal-grid {
                grid-template-columns: 1fr;
            }

            .hubbo-legal-side {
                position: static;
            }
        }
    </style>

    <section class="hubbo-legal-page">
        <div class="hubbo-legal-page__bg"></div>

        <div class="hubbo-legal-shell">
            <header class="hubbo-legal-hero">
                <span class="hubbo-legal-eyebrow"><span></span> Impressum</span>
                <h1>Angaben zum <br><strong>Projekt.</strong></h1>
                <p>
                    Diese Seite ist als Impressums-Platzhalter für {{ setting('hotel_name', 'Habbo Hotel') }} vorbereitet.
                    Trage vor Veröffentlichung die echten Betreiberangaben ein. Erfunden wirkende oder falsche Impressumsdaten
                    sollten auf einer öffentlichen Website nicht verwendet werden.
                </p>
                <div class="hubbo-legal-meta">
                    <span>Stand: {{ now()->format('d.m.Y') }}</span>
                    <span>URL: /impressum</span>
                    <a href="{{ url('/privacy') }}">Zum Datenschutz</a>
                </div>
            </header>

            <div class="hubbo-legal-grid">
                <article class="hubbo-legal-card">
                    <h2>Impressum</h2>

                    <p class="hubbo-legal-danger">
                        Platzhalterseite: Dieses Impressum ist noch nicht final. Die folgenden Angaben müssen durch echte,
                        korrekte und vollständige Betreiberangaben ersetzt werden.
                    </p>

                    <h3>Angaben gemäß Anbieterkennzeichnung</h3>
                    <div class="hubbo-legal-contact">
                        <div><strong>Betreiber:</strong> [Betreibername / Unternehmen eintragen]</div>
                        <div><strong>Anschrift:</strong> [Straße, Hausnummer, PLZ, Ort eintragen]</div>
                        <div><strong>Land:</strong> [Land eintragen]</div>
                        <div><strong>E-Mail:</strong> [Kontakt-E-Mail eintragen]</div>
                        <div><strong>Telefon:</strong> [optional / falls erforderlich eintragen]</div>
                    </div>

                    <h3>Vertretungsberechtigte Person</h3>
                    <p>
                        [Name der vertretungsberechtigten Person eintragen, falls erforderlich.]
                    </p>

                    <h3>Verantwortlich für Inhalte</h3>
                    <p>
                        [Name und Anschrift der inhaltlich verantwortlichen Person eintragen, falls erforderlich.]
                    </p>

                    <h3>Hinweis zum Fan-/Community-Projekt</h3>
                    <p>
                        {{ setting('hotel_name', 'Habbo Hotel') }} ist ein eigenständiges Community-/Retro-Hotel-Projekt.
                        Namen, Marken, Grafiken oder Begriffe Dritter können Eigentum der jeweiligen Rechteinhaber sein.
                        Dieses Projekt steht in keiner offiziellen Verbindung zu fremden Markeninhabern, sofern nicht ausdrücklich anders angegeben.
                    </p>

                    <h3>Haftung für Inhalte</h3>
                    <p>
                        Die Inhalte dieser Website werden mit Sorgfalt erstellt. Für die Richtigkeit, Vollständigkeit und Aktualität
                        der Inhalte wird keine Gewähr übernommen, soweit gesetzlich zulässig.
                    </p>

                    <h3>Kontakt</h3>
                    <p>
                        Für allgemeine Anfragen, Support oder rechtliche Hinweise nutze bitte die oben angegebene Kontaktadresse,
                        sobald diese final eingetragen wurde.
                    </p>
                </article>

                <aside class="hubbo-legal-card hubbo-legal-side">
                    <h2>Noch zu ersetzen</h2>
                    <p class="hubbo-legal-note">
                        Vor Livegang unbedingt echte Daten eintragen:
                    </p>
                    <ul>
                        <li>vollständiger Betreibername</li>
                        <li>ladungsfähige Anschrift</li>
                        <li>Kontakt-E-Mail</li>
                        <li>ggf. Telefonnummer</li>
                        <li>ggf. Rechtsform / Registerdaten</li>
                        <li>ggf. Umsatzsteuer-ID</li>
                        <li>Verantwortlicher für Inhalte</li>
                    </ul>

                    <h3>Interne Notiz</h3>
                    <p>
                        Diese Seite ist bewusst nicht als „Fake-Impressum“ formuliert, sondern als klarer Platzhalter.
                        So bleibt die Website sauber und kann später rechtssicher finalisiert werden.
                    </p>
                </aside>
            </div>
        </div>
    </section>
</x-app-layout>
