<?php
/**
 * The ten checks, in order, run once each (SPEC §9, "Order of the answer").
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist;

use Performant\LaunchChecklist\Checks\AdminEmail;
use Performant\LaunchChecklist\Checks\DebugDisplay;
use Performant\LaunchChecklist\Checks\DefaultCategory;
use Performant\LaunchChecklist\Checks\Https;
use Performant\LaunchChecklist\Checks\Maintenance;
use Performant\LaunchChecklist\Checks\Noindex;
use Performant\LaunchChecklist\Checks\Permalinks;
use Performant\LaunchChecklist\Checks\SampleContent;
use Performant\LaunchChecklist\Checks\SiteIcon;
use Performant\LaunchChecklist\Checks\Tagline;

/**
 * Knows the checks and runs them. A check that throws becomes "Could not check", so one
 * failure never hides the others.
 */
final class Registry {

	/**
	 * The checks in SPEC §7 order, after the perflaunch_checks filter. Anything that is not a
	 * Check, or repeats an id, is dropped.
	 *
	 * @return Check[]
	 */
	public function checks(): array {
		$checks = apply_filters(
			'perflaunch_checks',
			array(
				new Noindex(),
				new Https(),
				new Tagline(),
				new SiteIcon(),
				new SampleContent(),
				new AdminEmail(),
				new Permalinks(),
				new DefaultCategory(),
				new DebugDisplay(),
				new Maintenance(),
			)
		);

		$kept = array();
		foreach ( is_array( $checks ) ? $checks : array() as $check ) {
			if ( $check instanceof Check && ! isset( $kept[ $check->id() ] ) ) {
				$kept[ $check->id() ] = $check;
			}
		}

		return array_values( $kept );
	}

	/**
	 * The ids of the checks, in order.
	 *
	 * @return string[]
	 */
	public function ids(): array {
		return array_map( static fn( Check $check ): string => $check->id(), $this->checks() );
	}

	/**
	 * Runs every check once and returns the results keyed by id, in Registry order.
	 *
	 * @param Environment $env     The environment, read once by the caller.
	 * @param Ignored     $ignored The ignore list.
	 * @return array<string, Result>
	 */
	public function run( Environment $env, Ignored $ignored ): array {
		$ignore_list = $ignored->all();
		$results     = array();

		foreach ( $this->checks() as $check ) {
			$id     = $check->id();
			$result = $this->run_one( $check, $env );

			if ( in_array( $id, $ignore_list, true ) && in_array( $result->state(), array( Result::FIX, Result::EXPECTED ), true ) ) {
				$result = $result->with_state( Result::IGNORED );
			}

			$filtered       = apply_filters( 'perflaunch_result', $result, $id );
			$results[ $id ] = $filtered instanceof Result ? $filtered : $result;
		}

		return $results;
	}

	/**
	 * Runs one check; a throw becomes "Could not check" with the cause.
	 *
	 * @param Check       $check The check.
	 * @param Environment $env   The environment.
	 */
	private function run_one( Check $check, Environment $env ): Result {
		try {
			return $check->run( $env );
		} catch ( \Throwable $e ) {
			return Result::error( $e->getMessage() );
		}
	}
}
