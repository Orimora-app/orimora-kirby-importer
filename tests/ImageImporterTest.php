<?php

declare(strict_types=1);

namespace Orimora\Kirby\Tests;

use Orimora\Kirby\ImageImporter;
use PHPUnit\Framework\TestCase;

/**
 * Pure helpers of the image sideloader (URL discovery + kirbytag rewriting).
 * The download/createFile path needs a Kirby runtime and is not unit-tested here.
 */
final class ImageImporterTest extends TestCase
{
	public function testLocalImageSrcsFindsRelativeAttachmentsOnly(): void
	{
		$md = "intro\n\n![a](/uploads/attachments/team/a.png)\n"
			. "![b](https://cdn.example.com/x.png)\n" // absolute → ignored
			. "![c](/uploads/attachments/team/c.jpg \"title\")\n";

		self::assertSame(
			['/uploads/attachments/team/a.png', '/uploads/attachments/team/c.jpg'],
			ImageImporter::localImageSrcs($md)
		);
	}

	public function testLocalImageSrcsDeduplicates(): void
	{
		$md = "![](/uploads/attachments/t/x.png) and again ![alt](/uploads/attachments/t/x.png)";
		self::assertSame(['/uploads/attachments/t/x.png'], ImageImporter::localImageSrcs($md));
	}

	public function testLocalImageSrcsEmptyWhenNone(): void
	{
		self::assertSame([], ImageImporter::localImageSrcs('no images here'));
	}

	public function testKirbyImageTagWithAlt(): void
	{
		self::assertSame('(image: a.png alt: A cat)', ImageImporter::kirbyImageTag('a.png', 'A cat'));
	}

	public function testKirbyImageTagWithoutAlt(): void
	{
		self::assertSame('(image: a.png)', ImageImporter::kirbyImageTag('a.png', ''));
	}

	public function testKirbyImageTagSanitizesAlt(): void
	{
		// Newlines collapsed, the tag-terminating ')' stripped.
		self::assertSame(
			'(image: a.png alt: a b c)',
			ImageImporter::kirbyImageTag('a.png', "a\n b)  c")
		);
	}

	public function testFilenameForUsesUrlBasenameAndForcedExt(): void
	{
		self::assertSame(
			'15b1b6dba4395d5bc4b7636c303afd7d.png',
			ImageImporter::filenameFor('/uploads/attachments/team/15b1b6dba4395d5bc4b7636c303afd7d.png', 'png')
		);
	}

	public function testFilenameForFallsBackWhenBasenameEmpty(): void
	{
		self::assertSame('orimora-image.webp', ImageImporter::filenameFor('/uploads/attachments/t/.webp', 'webp'));
	}
}
