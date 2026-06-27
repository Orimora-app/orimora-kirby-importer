<?php

declare(strict_types=1);

namespace Orimora\Kirby;

/**
 * Mutable accumulator for one import/refresh run: per-outcome counts and
 * human-readable errors. Serializes to the JSON the route/CLI/Panel report.
 */
final class SyncReport
{
	public int $created   = 0;
	public int $updated   = 0;
	public int $unchanged = 0;
	public int $failed    = 0;

	/** @var array<int,string> */
	public array $errors = [];

	public function error(string $message): void
	{
		$this->errors[] = $message;
		$this->failed++;
	}

	/**
	 * @return array{created:int,updated:int,unchanged:int,failed:int,errors:array<int,string>}
	 */
	public function toArray(): array
	{
		return [
			'created'   => $this->created,
			'updated'   => $this->updated,
			'unchanged' => $this->unchanged,
			'failed'    => $this->failed,
			'errors'    => $this->errors,
		];
	}
}
