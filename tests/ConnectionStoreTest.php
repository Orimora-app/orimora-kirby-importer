<?php

declare(strict_types=1);

namespace Orimora\Kirby\Tests;

use Orimora\Kirby\ConnectionStore;
use PHPUnit\Framework\TestCase;

/**
 * Connection resolution (config wins over stored) + the write-only token merge.
 * The file I/O + kirby()->option access need a Kirby runtime; these pure helpers
 * carry the logic and are tested standalone.
 */
final class ConnectionStoreTest extends TestCase
{
	public function testConfigValueWinsWhenSet(): void
	{
		self::assertSame('https://cfg', ConnectionStore::resolve('https://cfg', 'https://stored'));
	}

	public function testFallsBackToStoredWhenConfigEmptyOrNull(): void
	{
		self::assertSame('https://stored', ConnectionStore::resolve('', 'https://stored'));
		self::assertSame('https://stored', ConnectionStore::resolve(null, 'https://stored'));
		self::assertSame('https://stored', ConnectionStore::resolve('   ', 'https://stored'));
	}

	public function testResolveTrims(): void
	{
		self::assertSame('https://cfg', ConnectionStore::resolve('  https://cfg  ', 'x'));
		self::assertSame('https://stored', ConnectionStore::resolve('', '  https://stored '));
	}

	public function testMergeTakesNewTokenAndTrimsUrl(): void
	{
		$out = ConnectionStore::merge(
			['url' => '  https://new  ', 'token' => 'kb_new'],
			['url' => 'https://old', 'token' => 'kb_old']
		);
		self::assertSame(['url' => 'https://new', 'token' => 'kb_new'], $out);
	}

	public function testMergeKeepsExistingTokenWhenBlank(): void
	{
		$out = ConnectionStore::merge(
			['url' => 'https://new', 'token' => ''],
			['url' => 'https://old', 'token' => 'kb_old']
		);
		self::assertSame('kb_old', $out['token']);

		$out2 = ConnectionStore::merge(['url' => 'https://new'], ['url' => '', 'token' => 'kb_old']);
		self::assertSame('kb_old', $out2['token']);
	}
}
