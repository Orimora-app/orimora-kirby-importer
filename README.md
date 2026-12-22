# Orimora Sync — Kirby plugin

Import **published Orimora documents** into Kirby pages by **browsing a folder
share and picking** the ones you want, over the read-only Pull-API. Orimora is the
source of truth for **title + body**; you map each collection to a Kirby parent
page + template, then curate which documents become pages. It builds on the
Orimora Pull-API (see the docs site).

> **Status:** v0.8.1. **Curation model** (browse → import selected — *not* a
> full mirror). Working core: read-only Pull-API client (folder-share token), a
> **Panel area** (connection editor, a **per-collection mapping table** with
> parent/template/status pickers, **browse & import** with per-doc state badges,
> "Refresh imported"), a **CLI command** and a **cron route** that refresh
> already-imported pages, **image sideload** (downloaded into the page +
> rewritten to Kirby `(image: …)` tags), and **optional mermaid rendering**
> (markup hook + a self-hosted snippet). Nothing is auto-imported or
> auto-unlisted. The Panel + messages are **multilingual** (English + German,
> following the Panel user's language). The page tree is flat (nesting is v2).

```
Orimora (folder share) ──GET /api/v1/documents?collectionId&format=markdown (Bearer kb_…)──▶ Kirby pages
```

## How it works

1. In **Orimora**, open a collection's menu → **"Connect to a service"**, target
   **CMS** — this mints a read-only, published-only **folder-share token** (`kb_…`).
2. In **Kirby**, open **Orimora** in the Panel and enter the **URL + folder-share
   token** under *Connection* → **Save connection**. (Stored under `site/orimora/`;
   the token is write-only and never shown again.)

   For a hardened setup you can instead set it in `site/config/config.php` — these
   take precedence and keep the secret out of any file (gitignore `site/orimora/`):
    ```php
    return [
      'orimora.sync.url'      => 'https://wiki.example.com',
      'orimora.sync.token'    => 'kb_…',
      'orimora.sync.routeKey' => '…random…', // optional: enables the cron route
    ];
    ```
3. Still in the Panel, under **Mapping**: each shared collection gets a row —
   choose its Kirby **parent page + template + status**, then **Save mapping**.
   Leave a collection's parent on *— skip —* to not import it. (Parent pages and
   templates must already exist in your Kirby site.) The mapping decides *where* an
   imported document lands.
4. Under **Browse & import**, load the documents, tick the ones you want, and
   **Import selected**. Each becomes a page under its mapped parent. A badge marks
   each doc as *new*, *imported*, or *newer version* (Orimora has a newer revision).
5. **Refresh imported** (or the headless run below) re-pulls **title + body** of the
   pages you already imported — it never imports new documents and never unlists
   anything. A document removed/unpublished in Orimora simply stops being refreshed;
   its page stays exactly as you left it. Curation is yours, not a mirror.

## Headless refresh (cron)

Keeps already-imported pages up to date (title + body); it does **not** import new
documents (that stays a deliberate browse-and-pick action). Either the Kirby CLI
command:

```bash
kirby orimora:sync
```

or the secret-gated route (set `orimora.sync.routeKey` first):

```bash
curl -fsS "https://your-site.example/orimora/sync?key=<routeKey>"
```

## Mermaid diagrams (optional)

Imported documents keep their ` ```mermaid ` code blocks. The plugin rewrites them
(via a `kirbytext:after` hook) into the `<pre class="mermaid">` markup the mermaid
library renders. Two one-time steps turn them into actual diagrams:

1. **Self-host the library** — drop `mermaid.min.js` into your site's `/assets/`:
   ```bash
   curl -L https://cdn.jsdelivr.net/npm/mermaid@11/dist/mermaid.min.js -o assets/mermaid.min.js
   ```
2. **Include the snippet** once, before `</body>` in your layout/template:
   ```php
   <?php snippet('orimora-mermaid') ?>
   ```

The library is only fetched on pages that actually contain a diagram. To load it
from elsewhere (a shared bundle, or a CDN if you must), set `orimora.sync.mermaidUrl`
in `config.php`. Rendering is opt-in by design — the plugin never injects frontend
JavaScript on its own.

## Install (from source)

The plugin needs **no PHP dependencies** — Kirby provides everything (HTTP,
pages, Kirbytext). Copy or symlink this directory into `site/plugins/orimora-sync`.
The Panel asset (`index.js`) is committed, so it works as-is.

To rebuild the Panel UI after changes:

```bash
npm install
npm run build      # kirbyup → index.js
```

## Security

- **No inbound endpoint** (other than the optional secret-gated cron route). The
  trust boundary is **outbound**: the plugin calls Orimora with the folder-share
  token. The token is read-only + published-only (enforced server-side), so it
  can neither write to Orimora nor expose drafts.
- **The token** is set either in the Panel (stored under `site/orimora/`, write-only,
  never shown again) or — for hardened setups — in `config.php`, which takes
  precedence and keeps the secret out of any file. The Panel only ever sees
  _whether_ a connection is configured, never the token itself.
- **Field-separator safety.** Content is written through Kirby's Page API, whose
  content serializer escapes the `----` field separator automatically — a Markdown
  body containing `----` (thematic breaks, tables, Setext headings) can never
  inject foreign Kirby fields (the class of advisory GHSA-x5mr-p6v4-wp93).
- The Panel API routes are guarded by Kirby (an authenticated Panel user); the
  cron route is guarded by a timing-safe key comparison.
- **No injected frontend JavaScript.** The mermaid feature only rewrites *markup*
  (`<pre class="mermaid">`); loading the library is opt-in via the snippet you add,
  from a source you control (self-hosted by default) — CSP-friendly, no inline
  `<script>`. The diagram source stays HTML-escaped through the rewrite.

## Source of truth (vs. the WordPress plugin)

Unlike the WordPress plugin (`Orimora-app/orimora-wordpress-importer`, which gives the CMS field-ownership
over slug/status/SEO), here **Orimora owns title + body** and a re-sync overwrites
them. Operators should treat imported pages as read-only mirrors. State this to
your editors.

## Translations

The Panel UI and all messages are translated, with **English (baseline/fallback)
and German** shipped. They follow the Panel user's language. Strings live in
`translations/en.php` + `translations/de.php` (flat `orimora.sync.*` keys) and are
registered via the plugin's `translations` extension — add a language by dropping
in another file and registering it; keep the keys in parity with `en.php`.

## Test

```bash
composer install
vendor/bin/phpunit       # pure unit tests: response parsing + mapping + normalization
```

## Roadmap (v2)

- **Tree hierarchy** — nest pages once the Pull-API exposes `parentDocumentId`.
- **Incremental refresh** — `updatedSince` cursor so a refresh pulls only changed
  documents (today a refresh re-pulls the full shared set each run).

## Contributing

Contributions are welcome. Please read the
[contributing guide](https://github.com/Orimora-app/.github/blob/main/CONTRIBUTING.md)
first: open an issue before larger changes, target the `dev` branch and sign off
your commits (`git commit -s`). Security issues are reported privately, see the
[security policy](https://github.com/Orimora-app/.github/blob/main/SECURITY.md).
