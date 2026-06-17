<?php

declare(strict_types=1);

namespace Orimora\Kirby\Tests;

use Orimora\Kirby\OrimoraClient;
use Orimora\Kirby\OrimoraException;
use PHPUnit\Framework\TestCase;

/**
 * Pure response-parsing tests — no Kirby runtime, no network.
 */
final class OrimoraClientTest extends TestCase
{
	public function testDecodeBodyParsesAnObject(): void
	{
		$decoded = OrimoraClient::decodeBody('{"data":[],"total":0}');
		$this->assertSame(0, $decoded['total']);
	}

	public function testDecodeBodyThrowsOnInvalidJson(): void
	{
		$this->expectException(OrimoraException::class);
		OrimoraClient::decodeBody('not json');
	}

	public function testExtractDataReturnsObjectRows(): void
	{
		$rows = OrimoraClient::extractData([
			'data' => [
				['id' => 'a', 'title' => 'A'],
				['id' => 'b', 'title' => 'B'],
			],
		]);

		$this->assertCount(2, $rows);
		$this->assertSame('a', $rows[0]['id']);
	}

	public function testExtractDataIsEmptyWhenDataMissing(): void
	{
		$this->assertSame([], OrimoraClient::extractData(['total' => 0]));
	}

	public function testExtractDataFiltersOutNonObjectRows(): void
	{
		$rows = OrimoraClient::extractData(['data' => [['id' => 'a'], 'garbage', 42, null]]);
		$this->assertCount(1, $rows);
		$this->assertSame('a', $rows[0]['id']);
	}
}
