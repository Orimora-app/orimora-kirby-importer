<?php

declare(strict_types=1);

namespace Orimora\Kirby;

/**
 * Mutable accumulator for one sync run: per-outcome counts, human-readable
 * errors, and the count of orphaned pages set to unlisted. Serializes to the
 * JSON the route/CLI/Panel report.
 */
final class SyncReport
{
	public int $created   = 0;
	public int $updated   = 0;
	public int $unchanged = 0;
	public int $failed    = 0;
	public int $orphaned  = 0;

	/** @var array<int,string> */
	public array $errors = [];

	public function error(string $message): void
	{
		$this->errors[] = $message;
		$this->failed++;
	}

	/**
	 * @return array{created:int,updated:int,unchanged:int,failed:int,orphaned:int,errors:array<int,string>}
	 */
	public function toArray(): array
	{
		return [
			'created'   => $this->created,
			'updated'   => $this->updated,
			'unchanged' => $this->unchanged,
			'failed'    => $this->failed,
			'orphaned'  => $this->orphaned,
			'errors'    => $this->errors,
		];
	}
}
