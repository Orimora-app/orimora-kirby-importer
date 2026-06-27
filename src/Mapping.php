<?php

declare(strict_types=1);

namespace Orimora\Kirby;

/**
 * Resolves which Kirby parent page + template + status an Orimora document maps
 * to, from the operator's per-collection rules. A document is matched on its
 * `collectionSlug` first, then `collectionId`; if no rule matches, the document
 * is skipped (returns null) — there is no catch-all.
 *
 * Pure value object — fully unit-tested without a Kirby runtime.
 */
final class Mapping
{
	/**
	 * @param array<int,array<string,string>> $rules
	 */
	public function __construct(
		private readonly array $rules
	) {
	}

	/**
	 * @param array<int,array<string,string>> $rules
	 */
	public static function fromArray(array $rules): self
	{
		return new self($rules);
	}

	/**
	 * Resolves a document to its target, or null when no rule matches (the
	 * document is then skipped).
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

		return null;
	}
}
