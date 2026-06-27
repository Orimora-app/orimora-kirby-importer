<?php

declare(strict_types=1);

namespace Orimora\Kirby;

use Kirby\Data\Json;
use Kirby\Filesystem\F;

/**
 * The Orimora connection (base URL + folder-share token), Panel-editable.
 *
 * Resolution mirrors the WordPress plugin: a `config.php` option
 * (`orimora.sync.url` / `orimora.sync.token`) ALWAYS wins (the hardened path —
 * the secret stays out of any stored file); otherwise the Panel-saved value
 * under `site/orimora/connection.json` is used. The token is write-only from the
 * Panel (a blank submit keeps the stored one) and is never returned to the Panel.
 *
 * Storage note: `connection.json` lives under `site/` — operators who keep the
 * token off disk should set it in `config.php` (and/or gitignore `site/orimora/`).
 */
final class ConnectionStore
{
	/** Memoized stored values — `connection.json` is read at most once per instance. */
	private ?array $stored = null;

	private function file(): string
	{
		return kirby()->root('site') . '/orimora/connection.json';
	}

	/** @return array{url:string,token:string} the stored (not config) values */
	public function load(): array
	{
		if ($this->stored !== null) {
			return $this->stored;
		}

		$file = $this->file();
		$data = F::exists($file) ? Json::read($file) : [];
		$data = is_array($data) ? $data : [];

		return $this->stored = [
			'url'   => trim((string) ($data['url'] ?? '')),
			'token' => trim((string) ($data['token'] ?? '')),
		];
	}

	/**
	 * Persists URL + token from the Panel. A blank token keeps the stored one.
	 *
	 * @param array<string,mixed> $input
	 */
	public function save(array $input): void
	{
		$merged = self::merge($input, $this->load());
		F::write($this->file(), Json::encode($merged, true));
		$this->stored = $merged;
	}

	/** True when a base URL is set but not over HTTPS (token would travel in clear). */
	public function urlIsInsecure(): bool
	{
		$url = $this->url();
		return $url !== '' && !str_starts_with(strtolower($url), 'https://');
	}

	/** Effective base URL — the config option wins over the stored value. */
	public function url(): string
	{
		return self::resolve(kirby()->option('orimora.sync.url'), $this->load()['url']);
	}

	/** Effective token — the config option wins over the stored value. */
	public function token(): string
	{
		return self::resolve(kirby()->option('orimora.sync.token'), $this->load()['token']);
	}

	public function urlFromConfig(): bool
	{
		return trim((string) kirby()->option('orimora.sync.url', '')) !== '';
	}

	public function tokenFromConfig(): bool
	{
		return trim((string) kirby()->option('orimora.sync.token', '')) !== '';
	}

	/** Config value wins when non-empty; else the stored fallback. Pure. */
	public static function resolve(mixed $configValue, string $stored): string
	{
		$config = trim((string) ($configValue ?? ''));
		return $config !== '' ? $config : trim($stored);
	}

	/**
	 * The {url, token} to persist: a blank token keeps the existing one. Pure
	 * (unit-tested).
	 *
	 * @param array<string,mixed>        $input
	 * @param array{url:string,token:string} $existing
	 * @return array{url:string,token:string}
	 */
	public static function merge(array $input, array $existing): array
	{
		$token = trim((string) ($input['token'] ?? ''));

		return [
			'url'   => trim((string) ($input['url'] ?? '')),
			'token' => $token !== '' ? $token : $existing['token'],
		];
	}
}
