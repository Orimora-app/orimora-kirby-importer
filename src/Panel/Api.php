<?php

declare(strict_types=1);

namespace Orimora\Kirby\Panel;

use Kirby\Exception\PermissionException;
use Orimora\Kirby\ConnectionStore;
use Orimora\Kirby\MappingStore;
use Orimora\Kirby\OrimoraClient;
use Orimora\Kirby\OrimoraException;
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
			'mapping' => (new MappingStore())->load(),
		];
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
	 * Runs a sync and returns the report.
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
