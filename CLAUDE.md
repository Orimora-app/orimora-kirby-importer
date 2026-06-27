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

## Modell: Pull / Browse-Import

Ein Folder-Share-Token authentifiziert **nur-lesende** GETs gegen Orimora; das
Plugin **zieht** die veröffentlichten Dokumente einer Collection und legt pro Doc
eine Kirby-Page an. **Orimora ist die Quelle der Wahrheit** — ein Re-Sync
überschreibt Titel + Body der Pages, die das Plugin besitzt (erkannt an
`orimoraid`). Pages ohne `orimoraid` werden nie angefasst.

## Stack & Konventionen

- PHP ≥ 8.2, Kirby 4/5. Namespace `Orimora\Kirby\` (PSR-4 → `src/`), via Kirbys
  `load()` in `index.php` autogeladen (kein Composer zur Laufzeit nötig).
- `declare(strict_types=1)` in jeder Datei. Tabs zum Einrücken (wie das Hauptrepo).
- **Keine externen PHP-Deps** — Kirby liefert `Remote` (HTTP), die Page-API und
  Kirbytext (Markdown-Rendering). Composer nur für die Dev-/Test-Toolchain.
- Panel-UI via `kirbyup` (`panel/` → gebautes `index.js` im Plugin-Root, **committet**).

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

## Sync-Invarianten (nicht aufweichen)

- **Full-Pull pro Sync** (kein `updatedSince`-Cursor in v1). Grund: die
  Orphan-Erkennung („im Pull nicht mehr gesehen → unlisted") ist nur bei einer
  vollständigen Liste korrekt. Inkrementell ist v2 — dann braucht die
  Orphan-Logik eine andere Quelle.
- **Kein Orphan-Sweep bei Pull-Fehler.** Schlägt ein `documents()`-Aufruf fehl,
  wird `pullFailed` gesetzt und der Sweep komplett übersprungen — sonst würde ein
  transienter Netzwerkfehler **alle** importierten Pages auf unlisted setzen
  (Datenverlust-nah). Diese Invariante in `SyncRunner` erhalten.
- **Orphans werden unlisted, nicht gelöscht** — fail-safe, nichts geht verloren.
- **Idempotenz:** gleicher `orimoraupdated` wie beim letzten Pull → `unchanged`,
  kein Schreibvorgang.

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
- `src/PageUpserter.php` — Page anlegen/aktualisieren (Kern; Kirby-Runtime).
- `src/SyncRunner.php` — Orchestrierung + Orphan-Sweep.
- `src/Panel/Api.php` — Backend-Handler für Area + API-Routen.
- `panel/` — Vue-Quelle der Panel-View (kirbyup → `index.js`).

## Tests

Kirby-freie Unit-Tests (`tests/`, PHPUnit): Client-Response-Parsing,
Mapping-Auflösung, `MappingStore::normalize`. Page-Upsert + Orphan-Sweep brauchen
eine Kirby-Laufzeit (Integrationstest in einer Kirby-Test-Suite, nicht hier). Neue
sicherheits-/parsing-kritische Logik bekommt ebenfalls einen Test.

## v1-Grenzen (bewusst)

Flacher Baum (keine Hierarchie) · eine Pull-Quelle · Full-Pull statt inkrementell.

**Bild-Sideload (umgesetzt):** `ImageImporter` lädt die relativen
`/uploads/attachments/…`-Bilder eines Docs mit dem Folder-Share-Token vom Orimora-Host,
legt sie als Page-File ab und schreibt den Body auf Kirby-`(image: …)`-Tags um (idempotent
über das `orimorasrc`-File-Meta; SVG ausgeschlossen). Setzt den App-seitigen Attachment-
Token-Zugriff voraus. Mermaid: ```mermaid-Fences bleiben als Code-Block im Body — ein
Diagramm-Rendering ist Sache der Site-Templates (ein Plugin kann das Frontend nicht erzwingen).
