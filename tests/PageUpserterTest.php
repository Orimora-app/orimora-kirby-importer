<?php

declare(strict_types=1);

namespace Orimora\Kirby\Tests;

use Orimora\Kirby\PageUpserter;
use PHPUnit\Framework\TestCase;

/**
 * Pure browse-badge logic — no Kirby runtime (the static helper instantiates
 * nothing). The create/update/refresh paths need a Kirby runtime and are covered
 * by integration testing in a real instance.
 */
final class PageUpserterTest extends TestCase
{
	public function testNewerWhenStoredDiffersFromDoc(): void
	{
		$this->assertSame('newer', PageUpserter::reimportState('2026-01-01', '2026-02-01'));
	}

	public function testImportedWhenEqual(): void
	{
		$this->assertSame('imported', PageUpserter::reimportState('2026-02-01', '2026-02-01'));
	}

	public function testImportedWhenDocUpdatedUnknown(): void
	{
		// Without a doc timestamp we cannot claim "newer" — treat as imported.
		$this->assertSame('imported', PageUpserter::reimportState('2026-02-01', ''));
	}

	public function testImportedWhenStoredUnknown(): void
	{
		// A page that stored no timestamp: don't nag with "newer" on every load.
		$this->assertSame('imported', PageUpserter::reimportState('', '2026-02-01'));
	}
}
