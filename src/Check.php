<?php
/**
 * The contract every check follows (SPEC §9, Hooks).
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist;

/**
 * One launch check: one question about the site, answered with a Result.
 */
interface Check {

	/**
	 * Stable id, also the anchor of the guide link and the key of the ignore list.
	 */
	public function id(): string;

	/**
	 * Short name shown on the screen.
	 */
	public function label(): string;

	/**
	 * Look at the site and answer. Reads only; never changes anything (SPEC §7).
	 *
	 * @param Environment $env The environment, read once per run.
	 */
	public function run( Environment $env ): Result;
}
