<?php

declare(strict_types=1);

namespace Orimora\Kirby;

use Kirby\Http\Remote;

/**
 * Read-only client for the Orimora public Pull-API, authenticated with a
 * folder-share token (`kb_…`). The plugin only ever READS — there is no inbound
 * endpoint. The token is restricted + published-only (enforced server-side), so
 * these calls only surface the shared collection's published documents.
 *
 *   GET {base}/api/v1/collections                                  → shared folder(s)
 *   GET {base}/api/v1/documents?collectionId=…&format=markdown      → published docs
 *
 * Transport (Remote) needs the Kirby runtime; the response parsers
 * ({@see decodeBody}, {@see extractData}) are pure and unit-tested standalone.
 */
final class OrimoraClient
{
	private const PAGE    = 100;
	private const TIMEOUT = 20;

	public function __construct(
		private readonly string $baseUrl,
		private readonly string $token
	) {
	}

	public static function fromConfig(): self
	{
		$conn = new ConnectionStore();
		return new self(rtrim($conn->url(), '/'), $conn->token());
	}

	public function isConfigured(): bool
	{
		return $this->baseUrl !== '' && $this->token !== '';
	}

	/**
	 * The collections the token can see (the shared folder).
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public function collections(): array
	{
		return self::extractData($this->get('/api/v1/collections'));
	}

	/**
	 * Published documents of a collection (offset-paginated, all pages).
	 *
	 * `$withMarkdown` controls whether each row carries its full `markdownText`
	 * body. The browse/list view only needs id/title/updatedAt, so it omits the
	 * (potentially large) bodies; the import + refresh steps request them.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public function documents(string $collectionId, bool $withMarkdown = true): array
	{
		$docs   = [];
		$offset = 0;
		do {
			$query = [
				'collectionId' => $collectionId,
				'limit'        => (string) self::PAGE,
				'offset'       => (string) $offset,
			];
			if ($withMarkdown) {
				$query['format'] = 'markdown';
			}

			$decoded = $this->get('/api/v1/documents', $query);
			$page    = self::extractData($decoded);
			$docs    = array_merge($docs, $page);
			$total   = is_int($decoded['total'] ?? null) ? (int) $decoded['total'] : count($docs);
			$offset += self::PAGE;
		} while (count($docs) < $total && count($page) > 0);

		return $docs;
	}

	/**
	 * GET a JSON endpoint. Throws on transport error, non-2xx, or invalid JSON.
	 *
	 * @param array<string,string> $query
	 * @return array<string,mixed>
	 */
	private function get(string $path, array $query = []): array
	{
		if (!$this->isConfigured()) {
			throw new OrimoraException(t('orimora.sync.error.notConfigured', 'Orimora connection is not configured.'));
		}

		$url = $this->baseUrl . $path;
		if ($query !== []) {
			$url .= '?' . http_build_query($query);
		}

		$res = Remote::get($url, [
			'timeout' => self::TIMEOUT,
			'headers' => [
				'Authorization' => 'Bearer ' . $this->token,
				'Accept'        => 'application/json',
			],
		]);

		$status = $res->code();
		if ($status === 401 || $status === 403) {
			throw new OrimoraException(t('orimora.sync.error.tokenRejected', 'Orimora rejected the token (check the folder-share token).'));
		}
		if ($status === null || $status < 200 || $status >= 300) {
			throw new OrimoraException(sprintf(t('orimora.sync.error.requestFailed', 'Orimora request failed (HTTP %s).'), $status ?? '—'));
		}

		return self::decodeBody((string) $res->content());
	}

	/**
	 * Decodes a JSON response body to an associative array. Pure (unit-tested).
	 *
	 * @return array<string,mixed>
	 */
	public static function decodeBody(string $body): array
	{
		$decoded = json_decode($body, true);
		if (!is_array($decoded)) {
			throw new OrimoraException('Invalid JSON response from Orimora.');
		}

		return $decoded;
	}

	/**
	 * Pulls the `data` array out of a decoded Pull-API response. Pure (unit-tested).
	 *
	 * @param array<string,mixed> $decoded
	 * @return array<int,array<string,mixed>>
	 */
	public static function extractData(array $decoded): array
	{
		$data = $decoded['data'] ?? null;
		if (!is_array($data)) {
			return [];
		}

		return array_values(array_filter($data, 'is_array'));
	}
}
