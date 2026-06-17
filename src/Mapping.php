<?php

declare(strict_types=1);

namespace Orimora\Kirby;

/**
 * Resolves which Kirby parent page + template + status an Orimora document maps
 * to, from the operator's rules. A document is matched on its `collectionSlug`
 * first, then `collectionId`; if no rule matches, the fallback (if any) applies.
 *
 * Pure value object — fully unit-tested without a Kirby runtime.
 */
final class Mapping
{
	/**
	 * @param array<int,array<string,string>> $rules
	 * @param ?array<string,string>           $fallback
	 */
	public function __construct(
		private readonly array $rules,
		private readonly ?array $fallback
	) {
	}

	/**
	 * @param array<int,array<string,string>> $rules
	 * @param ?array<string,string>           $fallback
	 */
	public static function fromArray(array $rules, ?array $fallback): self
	{
		return new self($rules, $fallback);
	}

	/**
	 * Resolves a document to its target, or null when nothing matches and there
	 * is no fallback (the document is then skipped).
	 *
	 * @param array<string,mixed> $doc a Pull-API document row
	 * @return ?array{parent:string,template:string,status:string}
	 */
	public function resolve(array $doc): ?array
	{
		$slug = (string) ($doc['collectionSlug'] ?? '');
		$id   = (string) ($doc['collectionId'] ?? '');

		foreach ($this->rules as $rule) {
			$key = $rule['collection'] ?? '';
			if (($slug !== '' && $key === $slug) || ($id !== '' && $key === $id)) {
				return [
					'parent'   => $rule['parent'],
					'template' => $rule['template'] ?? 'default',
					'status'   => $rule['status'] ?? 'unlisted',
				];
			}
		}

		if ($this->fallback !== null) {
			return [
				'parent'   => $this->fallback['parent'],
				'template' => $this->fallback['template'] ?? 'default',
				'status'   => $this->fallback['status'] ?? 'unlisted',
			];
		}

		return null;
	}
}
