# AtomCMS → Octane CMS port plan

Phase 1 is the website. Octane CMS runs on its own (own images, own database migrations); the housekeeping comes
in phase 2. Until then settings are changed in the website_settings table.

| Step | Scope | State |
|---|---|---|
| 1 Foundation | SvelteKit 3 + adapter-node, Tailwind 4 with the atom theme CSS, MySQL (Kysely) on the existing tables, website_settings, i18n from AtomCMS' lang files, sessions, /assets, layout (header, navigation, language, dark mode, footer), home page | done |
| 2 Auth | login (bcrypt / plain-text upgrade), two-factor challenge (app + recovery codes), logout | done |
| | register (looks, referral, beta code, captcha, word filter, accounts per address) | done |
| | forgot / reset password (website_password_resets, MAIL_*), maintenance page, bans page, staff two-factor requirement, two-factor settings (QR, recovery codes) | done |
| Themes | themes/Atom-Theme holds every page and component; a theme only holds the files it changes (`npm run theme:new`) | done |
| 3 Me, settings, game | My page (friends, referrals + reward, articles, Discord), account / preferences / friends / password / sessions / two-factor settings, game page (SSO ticket, client language, online players, pay a player through RCON with the secret), RCON client, PUBLIC_DIR for client files | done |
| 4a Community | articles (search, pages) with comments (limit, word filter, delete by author or delete_article_comments) and reactions, article HTML cleaned again on display, staff, teams, photos, leaderboard, rules | done |
| 4b Community | staff / team applications (open window, one per rank or team, captcha), rare values (categories, search, holders) | done |
| 4c Community extras | /community (player and news search, recommended news, friends online, busy rooms with "go to this room", top 5 by achievement points, popular tags, vacancies teaser); player tags (/community/tags: my tags, popular, search, tag fight; on the home profile widget); /community/vacancies (all open staff and team positions); article tags (AtomCMS' tags + taggables: housekeeping, article form, pills, filter). New pages in the atom look, after the texts in the lang files | done |
| 5a Help center | boxes (housekeeping, HTML cleaned), tickets (own / manage_website_tickets), replies on open tickets, close / reopen, edit, delete per permission; ticket text shown as text | done |
| 5b Shop | packages (currency / furniture / badge / rank items, rank and time limits, stock, per-player limit, gifts), website balance, vouchers, housekeeping editors and balance changes; PayPal top-ups (Orders v2: return capture + verified webhook, credited once, mismatches held for review, housekeeping list and re-check) | done |
| 5c Homes | /home/<name>: drag-and-drop editor (stickers, notes with text and colour, widgets, backgrounds; mouse, touch, arrow keys), inventory, home shop in hotel currencies (offline only, limits, backgrounds and widgets once), widgets (profile, rooms, badges, friends, groups, rating, guestbook), guestbook (1 a minute, owner or author deletes), ratings; default catalogue (20 sticker categories, 590 items) from AtomCMS' seeders; housekeeping editors | done |
| 5d Badge drawer, logo generator | 40x40 drawer (draw, erase, fill, pick, undo, import, grid); the browser sends raw pixels and the server writes the GIF; paid offline in the setting's currency; housekeeping publishes (gives the badge, RCON givebadge when reachable; ExternalTexts.json), edits, unpublishes, deletes. Logo generator (generate_logo): letters of 7 pixel fonts, one PNG becomes cms_logo, the previous generated logo is removed | done |
| HK 1 | housekeeping core: access per section (website_permissions), audit log, dashboard, website settings + permissions, news with image upload, players (rank, motto, mail, two-factor reset, ban / unban through RCON) | done |
| HK 2 | one described editor for teams, rule categories + rules, open positions, rare categories + values, maintenance tasks, word filter, beta codes; application review (team approval puts the player in the team); payments log | done |
| HK 3 | moderation (bans, room and private chat logs, command log, camera photos), ranks (names, badges, staff colours, prefix), emulator settings and texts with live reload; help tickets; hotel badges (upload, texts, give / take) | done |
| Social login | Google / Facebook / Apple (OpenID Connect + OAuth, state, nonce, PKCE), new players pick a name, connected accounts in the settings; never linked by mail | done |
| HK 4 | achievements (levels, rewards, points, new / delete), hotel chat word filter (the emulator's wordfilter), room ad pictures (ROOM_ADS_DIR); live reload over RCON. The catalogue stays with Polaris' Catalog Studio (versioned drafts) | done |

Upstream reference: AtomCMS (MIT) routes in `routes/web.php`, views in `resources/themes/atom/views`.
