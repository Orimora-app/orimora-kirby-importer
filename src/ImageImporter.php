<?php

declare(strict_types=1);

namespace Orimora\Kirby;

use Kirby\Cms\Page;
use Kirby\Http\Remote;
use Throwable;

/**
 * Sideloads the images of one imported document into its Kirby page, so content
 * is self-hosted instead of hot-linking auth-gated Orimora attachment URLs.
 *
 * Orimora serves a document's body as Markdown whose images are relative
 * attachment paths (`/uploads/attachments/<team>/<file>`). For each such image we
 * download the bytes from the Orimora host (absolute URL + the folder-share
 * Bearer token), store them as a page file, and rewrite the Markdown image to a
 * Kirby `(image: …)` tag referencing that file.
 *
 * Idempotent: a page file remembers its source URL in the `orimorasrc` meta
 * field, so a re-pull reuses it instead of downloading again.
 *
 * Only the relative attachment paths are touched; already-absolute images are
 * left untouched. SVG is intentionally excluded (stored-XSS vector).
 */
final class ImageImporter
{
	private const TIMEOUT   = 20;
	private const MAX_BYTES = 15728640; // 15 MB

	/** Markdown image whose src is a relative Orimora attachment path. */
	private const IMAGE_RE = '~!\[([^\]]*)\]\((/uploads/attachments/[^)\s"]+)((?:\s+"[^"]*")?)\)~';

	/** Allowed extensions → forced lower-case. SVG excluded on purpose. */
	private const ALLOWED_EXT = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'avif'];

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

	/**
	 * Rewrites the Markdown body, sideloading each local attachment image into
	 * `$page`. Returns the (possibly unchanged) body. Downloads that fail leave
	 * the original Markdown image in place.
	 */
	public function importForPage(Page $page, string $markdown): string
	{
		if ($this->baseUrl === '' || $this->token === '') {
			return $markdown;
		}

		$result = preg_replace_callback(self::IMAGE_RE, function (array $m) use ($page): string {
			$filename = $this->localFileFor($page, $m[2]);
			return $filename !== null ? self::kirbyImageTag($filename, $m[1]) : $m[0];
		}, $markdown);

		return is_string($result) ? $result : $markdown;
	}

	/** Returns the local page-file name for an Orimora image URL, or null on failure. */
	private function localFileFor(Page $page, string $url): ?string
	{
		// Never let a crafted body walk out of /uploads/attachments via `..`.
		if (str_contains($url, '..')) {
			return null;
		}

		// Idempotent: reuse a previously sideloaded file (matched by source URL).
		foreach ($page->files() as $file) {
			if ($file->orimorasrc()->value() === $url) {
				return $file->filename();
			}
		}

		$ext = strtolower((string) pathinfo((string) parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION));
		if (!in_array($ext, self::ALLOWED_EXT, true)) {
			return null;
		}

		$data = $this->download($this->baseUrl . $url);
		if ($data === null) {
			return null;
		}

		$tmp = tempnam(sys_get_temp_dir(), 'orimora');
		if ($tmp === false) {
			return null;
		}

		try {
			file_put_contents($tmp, $data);
			$file = $page->createFile([
				'source'   => $tmp,
				'filename' => self::filenameFor($url, $ext),
				'content'  => ['orimorasrc' => $url],
			]);
			return $file->filename();
		} catch (Throwable $e) {
			return null;
		} finally {
			@unlink($tmp);
		}
	}

	/**
	 * Downloads the bytes with the folder-share token. Null on
	 * non-200/empty/oversized/not-an-image.
	 */
	private function download(string $url): ?string
	{
		$headers = ['Authorization' => 'Bearer ' . $this->token];

		// Cheap pre-check: skip an oversized attachment before buffering it. If the
		// server omits Content-Length (or doesn't answer HEAD), the post-download
		// size guard below still applies.
		$head = Remote::head($url, ['timeout' => self::TIMEOUT, 'headers' => $headers]);
		if ($head->code() === 200) {
			$len = self::contentLength($head->headers());
			if ($len !== null && $len > self::MAX_BYTES) {
				return null;
			}
		}

		$res = Remote::get($url, ['timeout' => self::TIMEOUT, 'headers' => $headers]);
		if ($res->code() !== 200) {
			return null;
		}

		$data = (string) $res->content();
		if ($data === '' || strlen($data) > self::MAX_BYTES) {
			return null;
		}

		// Defense-in-depth: only store bytes that really are a raster image. Guards
		// against a compromised/misconfigured host serving non-image content (HTML,
		// SVG, …) under an image extension.
		if (getimagesizefromstring($data) === false) {
			return null;
		}

		return $data;
	}

	/**
	 * Case-insensitive Content-Length lookup, or null if absent/non-numeric. Pure.
	 *
	 * @param array<string,mixed> $headers
	 */
	public static function contentLength(array $headers): ?int
	{
		foreach ($headers as $key => $value) {
			if (strtolower((string) $key) === 'content-length') {
				$v = is_array($value) ? ($value[0] ?? '') : $value;
				return is_numeric($v) ? (int) $v : null;
			}
		}

		return null;
	}

	/**
	 * A safe, stable, collision-free file name from the Orimora URL. The basename
	 * is usually a hex hash already; a short hash of the full URL is appended so
	 * two different sources can never resolve to the same page-file name.
	 */
	public static function filenameFor(string $url, string $ext): string
	{
		$base = (string) pathinfo((string) parse_url($url, PHP_URL_PATH), PATHINFO_FILENAME);
		$base = strtolower((string) preg_replace('/[^a-z0-9]/i', '', $base));
		if ($base === '') {
			$base = 'orimora-image';
		}

		return $base . '-' . substr(sha1($url), 0, 8) . '.' . $ext;
	}

	/** Builds a Kirby `(image: file alt: …)` tag; alt is cleaned of tag-breaking chars. */
	public static function kirbyImageTag(string $filename, string $alt): string
	{
		$alt = trim((string) preg_replace('/\s+/', ' ', $alt));
		$alt = str_replace(')', '', $alt); // ')' would terminate the kirbytag early
		return $alt !== '' ? "(image: {$filename} alt: {$alt})" : "(image: {$filename})";
	}

	/**
	 * The relative attachment image URLs referenced by a Markdown body
	 * (unique). Pure — unit-tested without a Kirby runtime.
	 *
	 * @return array<int,string>
	 */
	public static function localImageSrcs(string $markdown): array
	{
		if (preg_match_all(self::IMAGE_RE, $markdown, $m) === false) {
			return [];
		}
		return array_values(array_unique($m[2]));
	}
}
