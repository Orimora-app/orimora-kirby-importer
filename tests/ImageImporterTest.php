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

	public function testFilenameForUsesUrlBasenameForcedExtAndHashSuffix(): void
	{
		$url = '/uploads/attachments/team/15b1b6dba4395d5bc4b7636c303afd7d.png';
		self::assertSame(
			'15b1b6dba4395d5bc4b7636c303afd7d-' . substr(sha1($url), 0, 8) . '.png',
			ImageImporter::filenameFor($url, 'png')
		);
	}

	public function testFilenameForFallsBackWhenBasenameEmpty(): void
	{
		$url = '/uploads/attachments/t/.webp';
		self::assertSame(
			'orimora-image-' . substr(sha1($url), 0, 8) . '.webp',
			ImageImporter::filenameFor($url, 'webp')
		);
	}

	public function testFilenameForDistinguishesSameBasenameDifferentUrl(): void
	{
		$a = ImageImporter::filenameFor('/uploads/attachments/team-a/img.png', 'png');
		$b = ImageImporter::filenameFor('/uploads/attachments/team-b/img.png', 'png');
		self::assertNotSame($a, $b);
	}

	public function testContentLengthIsCaseInsensitive(): void
	{
		self::assertSame(123, ImageImporter::contentLength(['Content-Length' => '123']));
		self::assertSame(123, ImageImporter::contentLength(['content-length' => '123']));
		self::assertNull(ImageImporter::contentLength(['X-Other' => '1']));
		self::assertNull(ImageImporter::contentLength(['Content-Length' => 'nope']));
	}
}
