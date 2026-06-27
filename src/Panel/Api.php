<?php

declare(strict_types=1);

namespace Orimora\Kirby\Panel;

use Kirby\Cms\Page;
use Kirby\Exception\PermissionException;
use Orimora\Kirby\ConnectionStore;
use Orimora\Kirby\MappingStore;
use Orimora\Kirby\OrimoraClient;
use Orimora\Kirby\OrimoraException;
use Orimora\Kirby\PageUpserter;
use Orimora\Kirby\SyncReport;
use Orimora\Kirby\SyncRunner;

/**
 * Backend handlers for the Orimora Panel area + its API routes. Everything here
 * runs inside an authenticated Panel request (Kirby guards the `api` routes).
 *
 * State-changing actions (save mapping, run sync) additionally require an admin:
 * a sync runs as the `kirby` user (full write), so it must not be triggerable by
 * a lower-privileged Panel user. The connection token is NEVER returned to the
 * Panel — only whether a connection is configured and the (non-secret) base URL.
 */
final class Api
{
	/** Guards the state-changing actions to admins. */
	private static function requireAdmin(): void
	{
		if (kirby()->user()?->isAdmin() !== true) {
			throw new PermissionException('Admin permission is required for this action.');
		}
	}

	/**
	 * Props for the initial server-rendered view.
	 *
	 * @return array<string,mixed>
	 */
	public static function initialProps(): array
	{
		return [
			...self::connectionState(),
			'mapping'   => (new MappingStore())->load(),
			'pages'     => self::pagesList(),
			'templates' => self::templatesList(),
		];
	}

	/**
	 * All Kirby pages (id + indented label) for the mapping parent picker.
	 * Defensive: a runtime hiccup yields an empty list rather than a Panel crash.
	 *
	 * @return array<int,array{id:string,label:string}>
	 */
	private static function pagesList(): array
	{
		$out = [];
		try {
			foreach (kirby()->site()->index() as $page) {
				$id    = (string) $page->id();
				$title = (string) $page->title()->value();
				$out[] = [
					'id'    => $id,
					'label' => str_repeat('— ', substr_count($id, '/')) . ($title !== '' ? $title : $id),
				];
			}
		} catch (\Throwable $e) {
			return [];
		}
		return $out;
	}

	/**
	 * Page template names for the mapping template picker — the page blueprints on
	 * disk, plus `default`. Filesystem-based (no blueprint-API guesswork).
	 *
	 * @return array<int,string>
	 */
	private static function templatesList(): array
	{
		$set = ['default' => true];
		try {
			$dir = kirby()->root('blueprints') . '/pages';
			foreach (glob($dir . '/*.yml') ?: [] as $file) {
				$set[basename($file, '.yml')] = true;
			}
		} catch (\Throwable $e) {
			// keep just 'default'
		}
		$list = array_keys($set);
		sort($list);
		return $list;
	}

	/**
	 * Non-secret connection status for the Panel (never the token itself).
	 *
	 * @return array<string,mixed>
	 */
	private static function connectionState(): array
	{
		$conn = new ConnectionStore();

		return [
			'configured'      => OrimoraClient::fromConfig()->isConfigured(),
			'baseUrl'         => $conn->url(),
			'hasToken'        => $conn->token() !== '',
			'urlFromConfig'   => $conn->urlFromConfig(),
			'tokenFromConfig' => $conn->tokenFromConfig(),
		];
	}

	/**
	 * Saves the Panel-entered connection (URL + token). Admin-only; the token is
	 * write-only (a blank value keeps the stored one). Returns the refreshed,
	 * token-free connection status.
	 *
	 * @param array<string,mixed> $input
	 * @return array<string,mixed>
	 */
	public static function saveConnection(array $input): array
	{
		self::requireAdmin();
		(new ConnectionStore())->save($input);

		return ['ok' => true, ...self::connectionState()];
	}

	/**
	 * The collections the folder-share token can see — populates the mapping
	 * editor. Returns `{ ok, collections }` or `{ ok:false, error }`.
	 *
	 * @return array<string,mixed>
	 */
	public static function collections(): array
	{
		try {
			$rows = OrimoraClient::fromConfig()->collections();
		} catch (OrimoraException $e) {
			return ['ok' => false, 'error' => $e->getMessage(), 'collections' => []];
		}

		$collections = array_map(static fn (array $c): array => [
			'id'   => (string) ($c['id'] ?? ''),
			'name' => (string) ($c['name'] ?? ''),
			'slug' => (string) ($c['slug'] ?? ''),
		], $rows);

		return ['ok' => true, 'collections' => $collections];
	}

	/**
	 * Browse the shared folder: every collection with its published documents and
	 * a per-document state badge (`new` / `imported` / `newer`) so the operator
	 * can curate what to import. Read-only — no admin gate.
	 *
	 * @return array<string,mixed>
	 */
	public static function browse(): array
	{
		try {
			$client      = OrimoraClient::fromConfig();
			$collections = $client->collections();
		} catch (OrimoraException $e) {
			return ['ok' => false, 'error' => $e->getMessage(), 'collections' => []];
		}

		$owned = self::ownedByOrimoraId();
		$out   = [];

		foreach ($collections as $collection) {
			$collectionId = (string) ($collection['id'] ?? '');
			if ($collectionId === '') {
				continue;
			}

			$entry = [
				'id'        => $collectionId,
				'name'      => (string) ($collection['name'] ?? ''),
				'documents' => [],
				'error'     => null,
			];

			try {
				// List view: no markdown bodies (lighter); import requests them.
				$docs = $client->documents($collectionId, false);
			} catch (OrimoraException $e) {
				$entry['error'] = $e->getMessage();
				$out[]          = $entry;
				continue;
			}

			foreach ($docs as $doc) {
				$id = (string) ($doc['id'] ?? '');
				if ($id === '') {
					continue;
				}
				$updated = (string) ($doc['updatedAt'] ?? '');
				$state   = isset($owned[$id])
					? PageUpserter::reimportState((string) $owned[$id]->orimoraupdated()->value(), $updated)
					: 'new';

				$entry['documents'][] = [
					'id'    => $id,
					'title' => (string) ($doc['title'] ?? '(untitled)'),
					'state' => $state,
				];
			}

			$out[] = $entry;
		}

		return ['ok' => true, 'collections' => $out];
	}

	/**
	 * Imports the selected documents of one collection as pages (curation, not a
	 * mirror — only what is picked). Admin-only; runs the write as the `kirby`
	 * user. Returns the import report.
	 *
	 * @param array<string,mixed> $input `{ collectionId: string, ids: string[] }`
	 * @return array<string,mixed>
	 */
	public static function import(array $input): array
	{
		self::requireAdmin();

		$collectionId = (string) ($input['collectionId'] ?? '');
		$ids          = $input['ids'] ?? [];
		$ids          = is_array($ids)
			? array_values(array_filter(array_map('strval', $ids), static fn (string $v): bool => $v !== ''))
			: [];

		$report = new SyncReport();
		if ($collectionId === '' || $ids === []) {
			$report->error('Nothing selected to import.');
			return ['ok' => false, 'report' => $report->toArray()];
		}

		return kirby()->impersonate('kirby', function () use ($collectionId, $ids, $report): array {
			$mapping = (new MappingStore())->mapping();

			try {
				// Import needs the bodies → request markdown here.
				$docs = OrimoraClient::fromConfig()->documents($collectionId, true);
			} catch (OrimoraException $e) {
				$report->error($e->getMessage());
				return ['ok' => false, 'report' => $report->toArray()];
			}

			/** @var array<string,array<string,mixed>> $byId */
			$byId = [];
			foreach ($docs as $doc) {
				$byId[(string) ($doc['id'] ?? '')] = $doc;
			}

			$upserter = new PageUpserter();
			foreach ($ids as $id) {
				if (!isset($byId[$id])) {
					$report->error(sprintf('Document "%s" is not in the shared folder.', $id));
					continue;
				}
				$target = $mapping->resolve($byId[$id]);
				if ($target === null) {
					$report->error(sprintf(
						'No mapping for "%s" — add a rule for its collection or set a fallback.',
						(string) ($byId[$id]['title'] ?? $id)
					));
					continue;
				}
				$upserter->upsert($byId[$id], $target, $report);
			}

			return ['ok' => $report->failed === 0, 'report' => $report->toArray()];
		});
	}

	/**
	 * Map of `orimoraid` → the page the plugin owns for it (drafts included).
	 * Powers the browse state badges. Best-effort: a traversal hiccup yields an
	 * empty map (everything then shows as `new`), never a Panel crash.
	 *
	 * @return array<string,Page>
	 */
	private static function ownedByOrimoraId(): array
	{
		$owned = [];
		try {
			foreach (kirby()->site()->index(true) as $page) {
				$oid = $page->orimoraid()->value();
				if ($oid !== null && $oid !== '') {
					$owned[(string) $oid] = $page;
				}
			}
		} catch (\Throwable $e) {
			return [];
		}
		return $owned;
	}

	/**
	 * @return array<string,mixed>
	 */
	public static function getMapping(): array
	{
		return ['ok' => true, 'mapping' => (new MappingStore())->load()];
	}

	/**
	 * @param array<string,mixed> $input
	 * @return array<string,mixed>
	 */
	public static function saveMapping(array $input): array
	{
		self::requireAdmin();

		$store = new MappingStore();
		$store->save($input);

		return ['ok' => true, 'mapping' => $store->load()];
	}

	/**
	 * Refreshes the pages the plugin already owns (re-pull title + body; no new
	 * pages, no unlisting) and returns the report. Admin-only.
	 *
	 * @return array<string,mixed>
	 */
	public static function sync(): array
	{
		self::requireAdmin();

		$report = (new SyncRunner())->run();

		return ['ok' => $report->failed === 0, 'report' => $report->toArray()];
	}
}
