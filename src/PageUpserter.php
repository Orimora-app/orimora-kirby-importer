<?php

declare(strict_types=1);

namespace Orimora\Kirby;

use Kirby\Cms\Page;
use Throwable;

/**
 * Creates or updates the Kirby page for one Orimora document.
 *
 * Two entry points, matching the curation model:
 *  - {@see upsert()} — the IMPORT path (browse → import selected). Creates the
 *    page under its mapped parent, or updates it if already imported there, and
 *    applies the mapped status.
 *  - {@see refresh()} — the REFRESH path ("Sync now" / cron / CLI). Updates a
 *    page the plugin already owns, in place, WITHOUT touching its status — the
 *    operator's curation (listed/unlisted/draft) is theirs to keep.
 *
 * Idempotency: each page stores the document's `orimoraid`; a re-pull updates the
 * SAME page, and a run whose `orimoraupdated` already matches is skipped.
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
	 * IMPORT: create the page under its mapped parent, or update it if already
	 * imported there. Applies the mapped status.
	 *
	 * @param array<string,mixed> $doc                       a Pull-API document row
	 * @param array{parent:string,template:string,status:string} $target
	 */
	public function upsert(array $doc, array $target, SyncReport $report): void
	{
		$id    = (string) ($doc['id'] ?? '');
		$title = trim((string) ($doc['title'] ?? ''));
		$slug  = trim((string) ($doc['slug'] ?? ''));

		if ($id === '' || $title === '' || $slug === '') {
			$report->error(sprintf(t('orimora.sync.error.missingFields', 'Skipped a document with missing id/title/slug (id "%s").'), $id));
			return;
		}

		$parent = page($target['parent']);
		if ($parent === null) {
			$report->error(sprintf(t('orimora.sync.error.parentNotFound', 'Parent page "%s" not found for "%s".'), $target['parent'], $title));
			return;
		}

		try {
			$existing = $parent->childrenAndDrafts()->filterBy('orimoraid', $id)->first();

			if ($existing !== null) {
				$this->updateExisting($existing, $this->buildContent($doc), true, $target['status'], $report);
				return;
			}

			$this->createNew($parent, $slug, $id, $this->buildContent($doc), $target, $report);
		} catch (Throwable $e) {
			// Never leak internals; identify the doc by title, not by token/URL.
			$report->error(sprintf('"%s": %s', $title, $e->getMessage()));
		}
	}

	/**
	 * REFRESH: update a page the plugin already owns, in place. Never creates and
	 * never changes the page's status — only title + body (+ sideloaded images)
	 * track Orimora.
	 *
	 * @param array<string,mixed> $doc a Pull-API document row
	 */
	public function refresh(Page $page, array $doc, SyncReport $report): void
	{
		$title = trim((string) ($doc['title'] ?? ''));
		try {
			$this->updateExisting($page, $this->buildContent($doc), false, '', $report);
		} catch (Throwable $e) {
			$report->error(sprintf('"%s": %s', $title !== '' ? $title : (string) $page->id(), $e->getMessage()));
		}
	}

	/**
	 * The badge for an already-imported document in the browse list: `newer` when
	 * Orimora has a newer revision than the imported page, else `imported`. Pure.
	 */
	public static function reimportState(string $storedUpdated, string $docUpdated): string
	{
		if ($docUpdated !== '' && $storedUpdated !== '' && $storedUpdated !== $docUpdated) {
			return 'newer';
		}

		return 'imported';
	}

	/**
	 * @param array<string,mixed> $doc
	 * @return array<string,string>
	 */
	private function buildContent(array $doc): array
	{
		return [
			'title'          => trim((string) ($doc['title'] ?? '')),
			'text'           => (string) ($doc['markdownText'] ?? ''),
			'date'           => (string) ($doc['publishedAt'] ?? ($doc['updatedAt'] ?? '')),
			'orimoraid'      => (string) ($doc['id'] ?? ''),
			'orimoraupdated' => (string) ($doc['updatedAt'] ?? ''),
		];
	}

	/**
	 * @param array<string,string> $content
	 */
	private function updateExisting(Page $existing, array $content, bool $applyStatus, string $status, SyncReport $report): void
	{
		if ($existing->orimoraupdated()->value() === $content['orimoraupdated'] && $content['orimoraupdated'] !== '') {
			$report->unchanged++;
			return;
		}

		$page = $existing->update($content);
		$page = $this->withImages($page, $content['text']);
		if ($applyStatus) {
			$this->applyStatus($page, $status);
		}
		$report->updated++;
	}

	/**
	 * @param array<string,string> $content
	 * @param array{parent:string,template:string,status:string} $target
	 */
	private function createNew(Page $parent, string $slug, string $id, array $content, array $target, SyncReport $report): void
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
