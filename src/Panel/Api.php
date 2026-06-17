<?php

declare(strict_types=1);

namespace Orimora\Kirby\Panel;

use Orimora\Kirby\MappingStore;
use Orimora\Kirby\OrimoraClient;
use Orimora\Kirby\OrimoraException;
use Orimora\Kirby\SyncRunner;

/**
 * Backend handlers for the Orimora Panel area + its API routes. Everything here
 * runs inside an authenticated Panel request (Kirby guards the `api` routes).
 *
 * The connection token is NEVER returned to the Panel — only whether a
 * connection is configured and the (non-secret) base URL.
 */
final class Api
{
	/**
	 * Props for the initial server-rendered view.
	 *
	 * @return array<string,mixed>
	 */
	public static function initialProps(): array
	{
		$client = OrimoraClient::fromConfig();

		return [
			'configured' => $client->isConfigured(),
			'baseUrl'    => (string) kirby()->option('orimora.sync.url', ''),
			'mapping'    => (new MappingStore())->load(),
		];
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
		$store = new MappingStore();
		$store->save($input);

		return ['ok' => true, 'mapping' => $store->load()];
	}

	/**
	 * Runs a sync and returns the report.
	 *
	 * @return array<string,mixed>
	 */
	public static function sync(): array
	{
		$report = (new SyncRunner())->run();

		return ['ok' => $report->failed === 0, 'report' => $report->toArray()];
	}
}
