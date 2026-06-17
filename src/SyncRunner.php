<?php

declare(strict_types=1);

namespace Orimora\Kirby;

/**
 * Orchestrates one sync: pull the shared folder(s) from Orimora, map each
 * published document to a Kirby parent/template/status, and create/update the
 * page. Orimora is the source of truth — a re-pull overwrites title + body of
 * the pages it owns (pages without an `orimoraid` are never touched).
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
			$report->error('Orimora connection is not configured (set orimora.sync.url and orimora.sync.token).');
			return $report;
		}

		$mapping  = (new MappingStore())->mapping();
		$upserter = new PageUpserter();

		try {
			$collections = $client->collections();
		} catch (OrimoraException $e) {
			$report->error($e->getMessage());
			return $report;
		}

		// orimora id → true, per Kirby parent id (for the orphan sweep below).
		/** @var array<string,array<string,true>> $seen */
		$seen       = [];
		$pullFailed = false;

		foreach ($collections as $collection) {
			$collectionId = (string) ($collection['id'] ?? '');
			if ($collectionId === '') {
				continue;
			}

			try {
				$docs = $client->documents($collectionId);
			} catch (OrimoraException $e) {
				// A failed pull must NOT trigger the orphan sweep — otherwise a
				// transient network error would unlist every imported page.
				$report->error($e->getMessage());
				$pullFailed = true;
				continue;
			}

			foreach ($docs as $doc) {
				$target = $mapping->resolve($doc);
				if ($target === null) {
					continue; // collection not mapped and no fallback → skip
				}

				$page = $upserter->upsert($doc, $target, $report);
				if ($page !== null) {
					$seen[$target['parent']][(string) ($doc['id'] ?? '')] = true;
				}
			}
		}

		if ($pullFailed === false) {
			$this->sweepOrphans($seen, $report);
		}

		return $report;
	}

	/**
	 * Pages we own (have an `orimoraid`) under a touched parent that were NOT in
	 * this run's pull are orphans — the document was unpublished or deleted in
	 * Orimora. We set them to `unlisted` rather than delete, so nothing is lost.
	 *
	 * @param array<string,array<string,true>> $seen
	 */
	private function sweepOrphans(array $seen, SyncReport $report): void
	{
		foreach ($seen as $parentId => $seenIds) {
			$parent = page($parentId);
			if ($parent === null) {
				continue;
			}

			foreach ($parent->childrenAndDrafts() as $child) {
				$oid = $child->orimoraid()->value();
				if ($oid === null || $oid === '' || isset($seenIds[$oid])) {
					continue; // not ours, or still present in Orimora
				}
				if ($child->status() !== 'unlisted') {
					$child->changeStatus('unlisted');
					$report->orphaned++;
				}
			}
		}
	}
}
