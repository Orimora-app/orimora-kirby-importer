# Kirby Adapter-Plugin (`orimora/kirby-sync`)

> Eigenständiges **PHP/Kirby**-Plugin in **eigenem Repo**
> (`Orimora-app/orimora-kirby-importer`, Branch-Flow `dev` → `main`). Orimora ist
> **kein** Monorepo — jedes Teilprojekt (App+Docs, Homepage, WordPress-/Kirby-Importer,
> n8n-Node, Obsidian-Plugin) ist ein separates Repo unter der Org `Orimora-app`.
> **Quelle/Vertrag:** die öffentliche Orimora-Lese-API
> `GET /api/v1/collections` und `GET /api/v1/documents?collectionId=…&format=markdown`.
> Bei Vertrags-Fragen dort nachsehen, nicht raten.
>
> ⚠️ Das Design-Doc nennt in §3 noch den **abgeschalteten** Endpoint
> `/api/v1/published/{channelId}/documents`. Das ist veraltet — der korrekte,
> hier implementierte Kontrakt ist `/api/v1/documents?collectionId=…&format=markdown`.

## Modell: Kuration (Browse → Import), KEIN Spiegel

Ein Folder-Share-Token authentifiziert **nur-lesende** GETs gegen Orimora. Der
Operator **browst** die veröffentlichten Dokumente (`Api::browse`) und **wählt
gezielt** aus, welche als Kirby-Page importiert werden (`Api::import`). Es wird
**nicht automatisch alles gespiegelt** und **nichts automatisch entlistet** —
bewusste Entscheidung des Users (Modellwechsel ab 0.5.0, vorher Voll-Pull-Spiegel
mit Orphan-Unlisting).

**Orimora ist die Quelle der Wahrheit für Titel + Body** der Pages, die das Plugin
besitzt (erkannt an `orimoraid`). „Refresh imported" / Cron / CLI (`SyncRunner`)
ziehen die geteilten Docs neu und **aktualisieren nur bereits importierte Pages**
in place — sie legen **keine** neuen an und ändern **keinen** Status. Pages ohne
`orimoraid` werden nie angefasst. Ein in Orimora entferntes/entveröffentlichtes
Doc lässt seine Page unverändert (kein Entlisten — der Operator entscheidet).

## Stack & Konventionen

- PHP ≥ 8.2, Kirby 4/5. Namespace `Orimora\Kirby\` (PSR-4 → `src/`), via Kirbys
  `load()` in `index.php` autogeladen (kein Composer zur Laufzeit nötig).
- `declare(strict_types=1)` in jeder Datei. Tabs zum Einrücken (wie das Hauptrepo).
- **Keine externen PHP-Deps** — Kirby liefert `Remote` (HTTP), die Page-API und
  Kirbytext (Markdown-Rendering). Composer nur für die Dev-/Test-Toolchain.
- Panel-UI via `kirbyup` (`panel/` → gebautes `index.js` im Plugin-Root, **committet**).
- **i18n ist Grundstandard** (DE + EN als Baseline, Fallback EN). Keine hardcoded
  User-Strings. Kataloge in `translations/{en,de}.php` (flache Keys `orimora.sync.*`),
  registriert via `translations`-Extension. Panel-Vue: `$t('key')`; PHP: `t('key',
  'EN-Fallback')` (mit `sprintf` für Platzhalter). Sprache folgt dem Panel-User.
  AUSNAHME: rein getestete, Kirby-freie Parser (z. B. `OrimoraClient::decodeBody`)
  bleiben literal — `t()` gibt es im Unit-Test ohne Kirby-Runtime nicht. Neue
  User-Strings IMMER in beide Kataloge (Key-Parität).

## Sicherheit (die Vertrauensgrenze)

- **Ausgehend.** Das Plugin ruft Orimora mit dem Folder-Share-Token (`Bearer kb_…`)
  über `Kirby\Http\Remote`. Token ist nur-lesend + nur-veröffentlicht
  (serverseitig erzwungen) → kann nichts schreiben/leaken.
- **Token-Hygiene / Verbindung:** `config.php` (`orimora.sync.url`/`.token`) **gewinnt
  immer** (gehärteter Pfad — Secret bleibt aus jeder Datei). Ist dort nichts gesetzt, gilt
  der **Panel-editierbare** Wert aus `site/orimora/connection.json` (`ConnectionStore`).
  Das Token ist **write-only** (leeres Feld behält das gespeicherte) und wird **nie** ans
  Panel zurückgegeben — die UI sieht nur _ob_ konfiguriert + die (nicht-geheime) Base-URL.
  Empfehlung in der UI: `site/orimora/` gitignoren bzw. das Token für Härtung in `config.php`.
- **`----`-Escaping ist KEIN Handarbeit-Footgun mehr.** Wir schreiben Inhalte über
  die **Kirby Page-API** (`Page::create`/`$page->update`), deren Content-Serializer
  den Feld-Separator `----` automatisch escaped. Ein Markdown-Body mit `----`
  (Thematic Breaks, Tabellen, Setext-Überschriften) kann so keine fremden
  Kirby-Felder injizieren (Klasse der Advisory GHSA-x5mr-p6v4-wp93). **Nicht** auf
  manuelles Datei-Schreiben umstellen, ohne das Escaping selbst zu übernehmen.
- Schreibende Operationen laufen via `kirby()->impersonate('kirby')` (Callback-Form,
  Auth wird danach wiederhergestellt) — damit Cron/CLI ohne eingeloggten User
  schreiben dürfen. Panel-API-Routen sind durch Kirbys Auth geschützt; die
  Cron-Route durch timing-safe `hash_equals` gegen `orimora.sync.routeKey`.

## Kurations-Invarianten (nicht aufweichen)

- **Import = nur Ausgewähltes.** Neue Docs kommen ausschließlich über Browse →
  Auswahl rein (`Api::import`). Kein automatischer Import neuer Docs.
- **Refresh berührt nur eigene Pages.** `SyncRunner` (Sync now / Cron / CLI)
  aktualisiert ausschließlich Pages mit `orimoraid`, **legt nie** welche an und
  **entlistet nie**. Ein fehlgeschlagener Collection-Pull überspringt nur deren
  Refresh — gefahrlos, weil ohne Sweep nichts auf unlisted gesetzt wird.
- **Status gehört dem Operator.** `refresh` ändert den Page-Status nie; `import`
  setzt ihn (aus dem Mapping) nur beim Erst-/Re-Import des ausgewählten Docs.
- **Kein Orphan-Sweep mehr.** Bewusst entfernt mit dem Kurationsmodell — ein in
  Orimora gelöschtes/entveröffentlichtes Doc lässt seine Page unangetastet.
- **Idempotenz:** gleicher `orimoraupdated` wie beim letzten Pull → `unchanged`,
  kein Schreibvorgang.
- **Listen-Pull ohne Markdown.** `documents($id, false)` für Browse (leichtgewichtig),
  `documents($id, true)` für Import + Refresh (braucht den Body).

## Aufbau

- `index.php` — Plugin-Registrierung: `options` (url/token/routeKey), `areas`
  (Panel), `api` (Panel-Backend), `routes` (Cron), `commands` (CLI).
- `src/OrimoraClient.php` — Pull-API-Client (`Remote`); pure Parser
  `decodeBody`/`extractData` sind Kirby-frei getestet.
- `src/Mapping.php` / `MappingStore.php` — Auflösung Collection→Ziel bzw.
  JSON-Persistenz (`site/orimora/mapping.json`); `normalize()` pure + getestet.
- `src/ConnectionStore.php` — Verbindung (URL+Token): config-Override gewinnt, sonst
  `site/orimora/connection.json` (Panel-editierbar, Token write-only); `resolve()`/`merge()`
  pure + getestet.
- `src/ImageImporter.php` — Bild-Sideload (download → Page-File → `(image: …)`-Rewrite);
  pure Helfer (`localImageSrcs`/`kirbyImageTag`/`filenameFor`) Kirby-frei getestet.
- `src/PageUpserter.php` — `upsert` (Import: anlegen/aktualisieren im Mapping-Parent,
  Status setzen) + `refresh` (nur Update, kein Statuswechsel); `reimportState()` pure
  + getestet (Browse-Badge). Kirby-Runtime für die Schreibpfade.
- `src/SyncRunner.php` — Refresh-Orchestrierung (eigene Pages aktualisieren; kein
  Anlegen, kein Sweep).
- `src/Mermaid.php` — `rewrite()` (pure, getestet): Code-Fence → `.mermaid`-Markup
  (`kirbytext:after`-Hook). `snippets/orimora-mermaid.php` + `assets/orimora-mermaid.js`
  = opt-in Frontend-Rendering (selbst gehostete Library).
- `src/Panel/Api.php` — Backend-Handler: connection + mapping + `browse` (Liste
  mit Status-Badges; speist auch das Mapping-Collection-Dropdown im Panel) +
  `import` (Auswahl, admin-gated) + `sync` (Refresh, admin-gated). Kein separater
  `collections`-Endpoint mehr (eine Quelle: browse).
- `panel/` — Vue-Quelle der Panel-View (kirbyup → `index.js`).

## Tests

Kirby-freie Unit-Tests (`tests/`, PHPUnit): Client-Response-Parsing,
Mapping-Auflösung, `MappingStore::normalize`, `PageUpserter::reimportState`
(Browse-Badge). Page-Upsert/Refresh + die Browse/Import-Orchestrierung brauchen
eine Kirby-Laufzeit (Integrationstest in einer Kirby-Test-Suite, nicht hier). Neue
sicherheits-/parsing-kritische Logik bekommt ebenfalls einen Test.

## Audit (0.8.1) — gehärtet + bewusst akzeptiert

Quality/Security-Audit gemacht. Basis solide (Token nie geloggt/zurückgegeben,
Mutationen admin-gated, `impersonate('kirby')` eng, SSL-Verify an, SVG aus,
`----`-Escaping via Page-API, Cron timing-safe). **Gehärtet:** Bild-Download prüft
jetzt echte Bild-Bytes (`getimagesizefromstring`, blockt Nicht-Bilder unter
Bild-Endung), HEAD-Vorabprüfung auf `Content-Length` vor dem Buffern, `..`-Pfade
abgelehnt, Dateiname mit URL-Hash-Suffix (keine Kollision), https-Warnung beim
Verbinden, `ConnectionStore` liest `connection.json` nur noch einmal/Instanz.
**Bewusst akzeptiert (v2/Backlog):** `browse` ist nicht admin-gated (read-only,
publizierte Inhalte); kein PHPStan (getkirby/kirby v4 nicht über Packagist);
`templatesList` nur Top-Level-Blueprints; `pagesList`/`ownedByOrimoraId`
traversieren den vollen Index (Admin-Kontext, vertretbar).

## v1-Grenzen (bewusst)

Flacher Baum (keine Hierarchie) · eine Pull-Quelle · Full-Pull statt inkrementell.

**Bild-Sideload (umgesetzt):** `ImageImporter` lädt die relativen
`/uploads/attachments/…`-Bilder eines Docs mit dem Folder-Share-Token vom Orimora-Host,
legt sie als Page-File ab und schreibt den Body auf Kirby-`(image: …)`-Tags um (idempotent
über das `orimorasrc`-File-Meta; SVG ausgeschlossen). Setzt den App-seitigen Attachment-
Token-Zugriff voraus.

**Mermaid (Weg A, opt-in):** `src/Mermaid.php::rewrite` (pure, getestet) wandelt per
`kirbytext:after`-Hook `<pre><code class="language-mermaid">` in `<pre class="mermaid">` —
Entities bleiben escaped (Browser dekodiert via `textContent`, kein `<`-Breakout). Das
Rendering ist bewusst **opt-in**: das Snippet `orimora-mermaid` (in `snippets/`, registriert)
bindet den schlanken Loader `assets/orimora-mermaid.js` ein, der die Library NUR auf Seiten
mit `.mermaid` lädt — Quelle = `orimora.sync.mermaidUrl`, Default `/assets/mermaid.min.js`
(selbst gehostet; KEIN Bundle im Plugin, mermaid-UMD ist 3,4 MB; KEIN Inline-JS → CSP-fest).
Es gibt KEIN fertiges Kirby-Mermaid-Plugin (Verzeichnis/GitHub/Mermaid-Ecosystem geprüft).
WICHTIG Kirby-Panel-Vue: `k-headline` hat KEINEN `#buttons`-Slot (nur `k-header`) — Buttons
sonst lautlos weg; daher Buttons in `<div class="k-orimora-head">` neben die Headline.
