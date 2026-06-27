<?php

declare(strict_types=1);

namespace Orimora\Kirby;

use Kirby\Cms\Page;
use Throwable;

/**
 * Creates or updates the Kirby page for one Orimora document.
 *
 * Idempotency: each page stores the document's `orimoraid`; a re-pull updates
 * the SAME page, and a run whose `orimoraupdated` already matches is skipped.
 *
 * Content is written through Kirby's Page API (`Page::create` / `$page->update`),
 * NOT by writing `.txt` files by hand. Kirby's content serializer escapes the
 * `----` field separator automatically, so a Markdown body containing `----`
 * (thematic breaks, tables, Setext headings) can never inject foreign Kirby
 * fields — the class of issue behind advisory GHSA-x5mr-p6v4-wp93. Callers must
 * run inside `kirby()->impersonate('kirby')`.
 */
final class PageUpserter
{
	private ImageImporter $images;

	public function __construct(?ImageImporter $images = null)
	{
		$this->images = $images ?? ImageImporter::fromConfig();
	}

	/**
	 * @param array<string,mixed> $doc                       a Pull-API document row
	 * @param array{parent:string,template:string,status:string} $target
	 * @return ?Page the touched page (for orphan tracking), or null on failure
	 */
	public function upsert(array $doc, array $target, SyncReport $report): ?Page
	{
		$id    = (string) ($doc['id'] ?? '');
		$title = trim((string) ($doc['title'] ?? ''));
		$slug  = trim((string) ($doc['slug'] ?? ''));

		if ($id === '' || $title === '' || $slug === '') {
			$report->error(sprintf('Skipped a document with missing id/title/slug (id "%s").', $id));
			return null;
		}

		$parent = page($target['parent']);
		if ($parent === null) {
			$report->error(sprintf('Parent page "%s" not found for "%s".', $target['parent'], $title));
			return null;
		}

		$content = [
			'title'          => $title,
			'text'           => (string) ($doc['markdownText'] ?? ''),
			'date'           => (string) ($doc['publishedAt'] ?? ($doc['updatedAt'] ?? '')),
			'orimoraid'      => $id,
			'orimoraupdated' => (string) ($doc['updatedAt'] ?? ''),
		];

		try {
			$existing = $parent->childrenAndDrafts()->filterBy('orimoraid', $id)->first();

			if ($existing !== null) {
				return $this->updateExisting($existing, $content, $target, $report);
			}

			return $this->createNew($parent, $slug, $id, $content, $target, $report);
		} catch (Throwable $e) {
			// Never leak internals; identify the doc by title, not by token/URL.
			$report->error(sprintf('"%s": %s', $title, $e->getMessage()));
			return null;
		}
	}

	/**
	 * @param array<string,string> $content
	 * @param array{parent:string,template:string,status:string} $target
	 */
	private function updateExisting(Page $existing, array $content, array $target, SyncReport $report): Page
	{
		if ($existing->orimoraupdated()->value() === $content['orimoraupdated'] && $content['orimoraupdated'] !== '') {
			$report->unchanged++;
			return $existing;
		}

		$page = $existing->update($content);
		$page = $this->withImages($page, $content['text']);
		$this->applyStatus($page, $target['status']);
		$report->updated++;

		return $page;
	}

	/**
	 * @param array<string,string> $content
	 * @param array{parent:string,template:string,status:string} $target
	 */
	private function createNew(Page $parent, string $slug, string $id, array $content, array $target, SyncReport $report): Page
	{
		// Two different documents can share a title (hence a slug) within one
		// folder; dedup by appending a short id suffix so the create never
		// collides with an unrelated sibling.
		if ($parent->childrenAndDrafts()->find($slug) !== null) {
			$slug .= '-' . substr(preg_replace('/[^a-z0-9]/i', '', $id) ?? $id, 0, 6);
		}

		$page = Page::create([
			'parent'   => $parent,
			'slug'     => $slug,
			'template' => $target['template'],
			'content'  => $content,
			'draft'    => true,
		]);

		$page = $this->withImages($page, $content['text']);
		$this->applyStatus($page, $target['status']);
		$report->created++;

		return $page;
	}

	/**
	 * Sideloads the body's Orimora images into the page and rewrites them to
	 * Kirby `(image: …)` tags; persists only if the body actually changed.
	 */
	private function withImages(Page $page, string $markdown): Page
	{
		$rewritten = $this->images->importForPage($page, $markdown);
		if ($rewritten !== $markdown) {
			$page = $page->update(['text' => $rewritten]);
		}

		return $page;
	}

	private function applyStatus(Page $page, string $status): void
	{
		// 'draft' = leave as a draft. 'listed'/'unlisted' = publish accordingly.
		if ($status === 'listed') {
			$page->changeStatus('listed');
		} elseif ($status === 'unlisted') {
			$page->changeStatus('unlisted');
		}
	}
}
