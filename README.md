# Orimora Sync — Kirby plugin

Import **published Orimora documents** into Kirby pages by **browsing a folder
share and pulling** them over the read-only Pull-API. Orimora is the source of
truth; the plugin maps each Orimora collection to a Kirby parent page + template
and writes one page per published document. It builds on the Orimora Pull-API (see the docs site).

> **Status:** v0.4.0. Pull / browse-import model. Working core: read-only
> Pull-API client (folder-share token), a **Panel area** (connection editor,
> mapping editor with collection/parent/template **pickers**, "Sync now"), full-pull
> sync with **orphan unlisting**, a **CLI command** and a
> **cron route**, and **image sideload** (downloaded into the page + rewritten to
> Kirby `(image: …)` tags). The page tree is flat (nesting is v2).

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
3. Still in the Panel: load the shared collections, map each to a Kirby **parent
   page + template + status**, and **Save mapping**. (The target parent pages and
   templates must already exist in your Kirby site.)
4. Hit **Sync now** — or run it headless (below). Each published document becomes
   a page under its mapped parent. A re-sync overwrites title + body of the pages
   it owns; documents removed/unpublished in Orimora are set to **unlisted**.

## Headless sync (cron)

Either the Kirby CLI command:

```bash
kirby orimora:sync
```

or the secret-gated route (set `orimora.sync.routeKey` first):

```bash
curl -fsS "https://your-site.example/orimora/sync?key=<routeKey>"
```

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

## Source of truth (vs. the WordPress plugin)

Unlike the WordPress plugin (`Orimora-app/orimora-wordpress-importer`, which gives the CMS field-ownership
over slug/status/SEO), here **Orimora owns title + body** and a re-sync overwrites
them. Operators should treat imported pages as read-only mirrors. State this to
your editors.

## Test

```bash
composer install
vendor/bin/phpunit       # pure unit tests: response parsing + mapping + normalization
```

## Roadmap (v2)

- **Tree hierarchy** — nest pages once the Pull-API exposes `parentDocumentId`.
- **Incremental** — `updatedSince` cursor (today every sync is a full pull, which
  keeps orphan detection correct).
- **Panel-editable connection** — optional, with a clear "secret leaves config" warning.
