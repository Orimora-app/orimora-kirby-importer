# Kirby Adapter-Plugin (`orimora/kirby-sync`)

> Eigenständiges **PHP/Kirby**-Plugin im Monorepo (wie `wordpress/`, `obsidian/`).
> **Kein** `git init` hier — wird bei der Org-Aufteilung in ein eigenes Repo
> extrahiert. **Quelle/Vertrag:** die öffentliche Orimora-Lese-API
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
- **Token-Hygiene:** ausschließlich aus `config.php` (`orimora.sync.token`), **nie**
  in einer Panel-editierbaren Content-/Storage-Datei (würde in Backups/Git landen).
  Die Panel-UI sieht nur _ob_ konfiguriert ist, nie das Token.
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

Flacher Baum (keine Hierarchie) · Bilder bleiben absolute URLs (Sideload v2) ·
eine Pull-Quelle · Full-Pull statt inkrementell · Verbindung config-only
(Panel-editierbar erst, wenn die Secret-Frage sauber gelöst ist).
