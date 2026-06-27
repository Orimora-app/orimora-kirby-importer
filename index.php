<?php

declare(strict_types=1);

use Kirby\Cms\App as Kirby;
use Orimora\Kirby\Mermaid;
use Orimora\Kirby\OrimoraClient;
use Orimora\Kirby\Panel\Api;
use Orimora\Kirby\SyncRunner;

// PSR-4 autoloading without Composer, so the plugin works when dropped into
// site/plugins/ directly. (Composer is only needed for the dev/test toolchain.)
// Paths are relative to the base ($base, 2nd arg) — Kirby prepends it. Passing
// absolute paths here AND a base double-prefixes them ("…/plugin//…/plugin/src").
load([
	'Orimora\\Kirby\\OrimoraClient'      => 'src/OrimoraClient.php',
	'Orimora\\Kirby\\OrimoraException'   => 'src/OrimoraException.php',
	'Orimora\\Kirby\\Mapping'            => 'src/Mapping.php',
	'Orimora\\Kirby\\MappingStore'       => 'src/MappingStore.php',
	'Orimora\\Kirby\\Mermaid'            => 'src/Mermaid.php',
	'Orimora\\Kirby\\ConnectionStore'    => 'src/ConnectionStore.php',
	'Orimora\\Kirby\\ImageImporter'      => 'src/ImageImporter.php',
	'Orimora\\Kirby\\PageUpserter'       => 'src/PageUpserter.php',
	'Orimora\\Kirby\\SyncReport'         => 'src/SyncReport.php',
	'Orimora\\Kirby\\SyncRunner'         => 'src/SyncRunner.php',
	'Orimora\\Kirby\\Panel\\Api'         => 'src/Panel/Api.php',
], __DIR__);

Kirby::plugin('orimora/sync', [
	// ── Connection (config wins; otherwise Panel-editable, see ConnectionStore) ─
	// The folder-share token is a secret. Set it in the Panel, or — for a hardened
	// setup — in site/config/config.php (these take precedence over the Panel):
	//   'orimora.sync.url'   => 'https://wiki.example.com',
	//   'orimora.sync.token' => 'kb_…',
	//   'orimora.sync.routeKey' => '<random>',  // enables the cron route
	'options' => [
		'url'        => '',
		'token'      => '',
		'routeKey'   => '',
		// Where the `orimora-mermaid` snippet loads the mermaid library from.
		// Empty → your site's /assets/mermaid.min.js (self-hosted default).
		'mermaidUrl' => '',
	],

	// ── Frontend: turn imported ```mermaid blocks into render-ready markup ────
	// The companion `orimora-mermaid` snippet (include before </body>) loads the
	// library and renders them. Rendering is opt-in; this hook only adjusts markup.
	'hooks' => [
		'kirbytext:after' => fn (string $text): string => Mermaid::rewrite($text),
	],

	'snippets' => [
		'orimora-mermaid' => __DIR__ . '/snippets/orimora-mermaid.php',
	],

	// ── i18n: English baseline + German; resolves to the Panel user's language ─
	'translations' => [
		'en' => require __DIR__ . '/translations/en.php',
		'de' => require __DIR__ . '/translations/de.php',
	],

	// ── Panel: connection, mapping, browse & import, refresh ──────────────────
	'areas' => [
		'orimora' => fn () => [
			'label' => 'Orimora',
			'icon'  => 'download',
			'menu'  => true,
			'link'  => 'orimora',
			'views' => [
				[
					'pattern' => 'orimora',
					'action'  => fn () => [
						'component' => 'orimora-sync-view',
						'title'     => 'Orimora Sync',
						'props'     => Api::initialProps(),
					],
				],
			],
		],
	],

	// ── Panel-facing API (auth-guarded by Kirby; Panel user must be logged in) ─
	'api' => [
		'routes' => [
			[
				'pattern' => 'orimora/connection',
				'method'  => 'POST',
				'action'  => fn () => Api::saveConnection(kirby()->request()->body()->toArray()),
			],
			[
				'pattern' => 'orimora/mapping',
				'method'  => 'GET',
				'action'  => fn () => Api::getMapping(),
			],
			[
				'pattern' => 'orimora/mapping',
				'method'  => 'POST',
				'action'  => fn () => Api::saveMapping(kirby()->request()->body()->toArray()),
			],
			[
				'pattern' => 'orimora/browse',
				'method'  => 'GET',
				'action'  => fn () => Api::browse(),
			],
			[
				'pattern' => 'orimora/import',
				'method'  => 'POST',
				'action'  => fn () => Api::import(kirby()->request()->body()->toArray()),
			],
			[
				'pattern' => 'orimora/sync',
				'method'  => 'POST',
				'action'  => fn () => Api::sync(),
			],
		],
	],

	// ── Cron / webhook trigger: a secret-gated frontend route ────────────────
	// REFRESHES the already-imported pages (no new imports, no unlisting — curation
	// model). Enabled only when `orimora.sync.routeKey` is set. Call from cron:
	//   curl -fsS "https://your-site/orimora/sync?key=<routeKey>"
	'routes' => [
		[
			'pattern' => 'orimora/sync',
			'method'  => 'GET|POST',
			'action'  => function () {
				$expected = (string) kirby()->option('orimora.sync.routeKey', '');
				$given    = (string) (get('key') ?? '');

				if ($expected === '' || hash_equals($expected, $given) === false) {
					return \Kirby\Http\Response::json(['error' => 'Forbidden'], 403);
				}

				$report = (new SyncRunner())->run();
				return \Kirby\Http\Response::json($report->toArray(), 200);
			},
		],
	],

	// ── Kirby CLI command (getkirby/cli): `kirby orimora:sync` ────────────────
	'commands' => [
		'orimora:sync' => [
			'description' => 'Refresh already-imported Orimora pages (no new imports, no unlisting)',
			'args'        => [],
			'command'     => function ($cli): void {
				$report = (new SyncRunner())->run();
				$cli->success(sprintf(
					t('orimora.sync.cli.result', 'Orimora refresh: %d updated, %d unchanged, %d failed.'),
					$report->updated,
					$report->unchanged,
					$report->failed
				));
				foreach ($report->errors as $err) {
					$cli->error($err);
				}
			},
		],
	],
]);
