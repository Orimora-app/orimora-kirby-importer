<?php

declare(strict_types=1);

namespace Orimora\Kirby\Tests;

use Orimora\Kirby\Mapping;
use Orimora\Kirby\MappingStore;
use PHPUnit\Framework\TestCase;

/**
 * Pure mapping-resolution + normalization tests — no Kirby runtime.
 */
final class MappingTest extends TestCase
{
	private function mapping(): Mapping
	{
		return Mapping::fromArray(
			[
				['collection' => 'handbuch', 'parent' => 'docs', 'template' => 'article', 'status' => 'listed'],
				['collection' => 'col-id-123', 'parent' => 'notes', 'template' => 'note', 'status' => 'unlisted'],
			],
			['parent' => 'inbox', 'template' => 'default', 'status' => 'unlisted']
		);
	}

	public function testResolvesByCollectionSlug(): void
	{
		$target = $this->mapping()->resolve(['collectionSlug' => 'handbuch', 'collectionId' => 'x']);
		$this->assertSame('docs', $target['parent']);
		$this->assertSame('article', $target['template']);
		$this->assertSame('listed', $target['status']);
	}

	public function testResolvesByCollectionId(): void
	{
		$target = $this->mapping()->resolve(['collectionSlug' => 'unmapped', 'collectionId' => 'col-id-123']);
		$this->assertSame('notes', $target['parent']);
	}

	public function testFallsBackWhenNoRuleMatches(): void
	{
		$target = $this->mapping()->resolve(['collectionSlug' => 'nope', 'collectionId' => 'nope']);
		$this->assertSame('inbox', $target['parent']);
	}

	public function testReturnsNullWhenNoMatchAndNoFallback(): void
	{
		$mapping = Mapping::fromArray([], null);
		$this->assertNull($mapping->resolve(['collectionSlug' => 'x']));
	}

	public function testNormalizeDropsIncompleteRules(): void
	{
		$out = MappingStore::normalize([
			'rules' => [
				['collection' => 'a', 'parent' => 'docs'],   // ok → template/status defaulted
				['collection' => '', 'parent' => 'docs'],     // no source → dropped
				['collection' => 'b', 'parent' => ''],        // no target → dropped
				'garbage',                                     // not an array → dropped
			],
		]);

		$this->assertCount(1, $out['rules']);
		$this->assertSame('default', $out['rules'][0]['template']);
		$this->assertSame('unlisted', $out['rules'][0]['status']);
		$this->assertNull($out['fallback']);
	}

	public function testNormalizeCoercesUnknownStatusToUnlisted(): void
	{
		$out = MappingStore::normalize([
			'rules' => [['collection' => 'a', 'parent' => 'docs', 'status' => 'bogus']],
		]);
		$this->assertSame('unlisted', $out['rules'][0]['status']);
	}

	public function testNormalizeKeepsFallbackOnlyWithParent(): void
	{
		$withParent = MappingStore::normalize(['fallback' => ['parent' => 'inbox']]);
		$this->assertSame('inbox', $withParent['fallback']['parent']);

		$withoutParent = MappingStore::normalize(['fallback' => ['template' => 'default']]);
		$this->assertNull($withoutParent['fallback']);
	}
}
