<?php
/**
 * A content change run once by a person: a seed, a backfill, an import or a
 * bulk edit. Each task is one dated file in the project's maintenance folder
 * that returns an instance of a class extending this one.
 *
 * A task changes content only through the Run it is given, so every task gets
 * a dry run and an undo for free. Reading is direct.
 *
 * @package Brother\Baseline
 */

namespace Brother\Baseline\Maintenance;

abstract class Task {

	/**
	 * One line for `wp <project> maintenance list`.
	 */
	abstract public function description(): string;

	abstract public function run( Run $run ): void;

	/**
	 * Outgoing HTTP is blocked while a task runs, so nothing reaches a payment
	 * provider, a mail service or a webhook. A task that must call out says so.
	 */
	public function allows_http(): bool {
		return false;
	}
}
