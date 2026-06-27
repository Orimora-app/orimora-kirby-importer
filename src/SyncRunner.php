<?php

declare(strict_types=1);

namespace Orimora\Kirby;

/**
 * Refreshes the curated set: re-pull every shared collection and update the pages
 * the plugin already owns (an `orimoraid` matches). This is the "Sync now" /
 * cron / CLI action.
 *
 * Curation model (NOT a mirror): it never CREATES pages — new documents are
 * brought in deliberately via browse → import (see {@see Panel\Api::import()}) —
 * and it never unlists anything. A document removed/unpublished in Orimora simply
 * stops being refreshed; its page stays exactly as the operator left it. Only
 * title + body (+ sideloaded images) track Orimora; status is the operator's.
 *
 * Runs as the `kirby` user via {@see App::impersonate()} so it has write
 * permission from cron/CLI (no logged-in user) as well as from the Panel.
 */
final class SyncRunner
{
	public function run(): SyncReport
	{
		return kirby()->impersonate('kirby', fn (): SyncReport => $this->execute());
	}

	private function execute(): SyncReport
	{
		$report = new SyncReport();
		$client = OrimoraClient::fromConfig();

		if ($client->isConfigured() === false) {
			$report->error(t('orimora.sync.error.notConfigured', 'Orimora connection is not configured (set orimora.sync.url and orimora.sync.token).'));
			return $report;
		}

		try {
			$collections = $client->collections();
		} catch (OrimoraException $e) {
			$report->error($e->getMessage());
			return $report;
		}

		// Pull the shared documents once, indexed by Orimora id. A failed pull of
		// one collection just means its pages are not refreshed this run — safe,
		// because we never unlist (curation, not mirror).
		/** @var array<string,array<string,mixed>> $byId */
		$byId = [];
		foreach ($collections as $collection) {
			$collectionId = (string) ($collection['id'] ?? '');
			if ($collectionId === '') {
				continue;
			}

			try {
				foreach ($client->documents($collectionId, true) as $doc) {
					$id = (string) ($doc['id'] ?? '');
					if ($id !== '') {
						$byId[$id] = $doc;
					}
				}
			} catch (OrimoraException $e) {
				$report->error($e->getMessage());
			}
		}

		$upserter = new PageUpserter();

		// Walk every page we own (drafts included) and refresh in place.
		foreach (kirby()->site()->index(true) as $page) {
			$oid = $page->orimoraid()->value();
			if ($oid === null || $oid === '' || !isset($byId[$oid])) {
				continue; // not ours, or its document is no longer shared
			}
			$upserter->refresh($page, $byId[$oid], $report);
		}

		return $report;
	}
}
