<?php

declare(strict_types=1);

namespace Orimora\Kirby;

use Kirby\Data\Json;
use Kirby\Filesystem\F;

/**
 * Persists the Panel-editable mapping (Orimora collection → Kirby parent page +
 * template + status) as JSON under `site/orimora/`. Connection (URL + token) is
 * NOT stored here — it lives in config so the secret token never lands in a
 * content/storage file (which could end up in backups or git).
 *
 * Stored shape:
 *   {
 *     "rules":    [ { "collection": "handbuch", "parent": "docs", "template": "article", "status": "listed" } ],
 *     "fallback": { "parent": "inbox", "template": "default", "status": "unlisted" } | null
 *   }
 */
final class MappingStore
{
	private function file(): string
	{
		return kirby()->root('site') . '/orimora/mapping.json';
	}

	/**
	 * @return array{rules:array<int,array<string,string>>,fallback:?array<string,string>}
	 */
	public function load(): array
	{
		$file = $this->file();
		$data = F::exists($file) ? Json::read($file) : [];

		return self::normalize(is_array($data) ? $data : []);
	}

	/**
	 * Persists rules + fallback (from the Panel).
	 *
	 * @param array<string,mixed> $input
	 */
	public function save(array $input): void
	{
		F::write($this->file(), Json::encode(self::normalize($input), true));
	}

	public function mapping(): Mapping
	{
		$data = $this->load();
		return Mapping::fromArray($data['rules'], $data['fallback']);
	}

	/**
	 * Coerces arbitrary input into the stored shape. Pure (unit-tested).
	 *
	 * @param array<string,mixed> $data
	 * @return array{rules:array<int,array<string,string>>,fallback:?array<string,string>}
	 */
	public static function normalize(array $data): array
	{
		$rules = [];
		foreach (($data['rules'] ?? []) as $rule) {
			if (!is_array($rule)) {
				continue;
			}
			$collection = trim((string) ($rule['collection'] ?? ''));
			$parent     = trim((string) ($rule['parent'] ?? ''));
			if ($collection === '' || $parent === '') {
				continue; // a rule without a source + target is meaningless
			}
			$rules[] = [
				'collection' => $collection,
				'parent'     => $parent,
				'template'   => trim((string) ($rule['template'] ?? 'default')) ?: 'default',
				'status'     => self::status((string) ($rule['status'] ?? 'unlisted')),
			];
		}

		$fallback = null;
		$fb       = $data['fallback'] ?? null;
		if (is_array($fb) && trim((string) ($fb['parent'] ?? '')) !== '') {
			$fallback = [
				'parent'   => trim((string) $fb['parent']),
				'template' => trim((string) ($fb['template'] ?? 'default')) ?: 'default',
				'status'   => self::status((string) ($fb['status'] ?? 'unlisted')),
			];
		}

		return ['rules' => $rules, 'fallback' => $fallback];
	}

	private static function status(string $value): string
	{
		return in_array($value, ['listed', 'unlisted', 'draft'], true) ? $value : 'unlisted';
	}
}
