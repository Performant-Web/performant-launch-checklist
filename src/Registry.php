<?php
/**
 * The built-in checks, in order, run once each (SPEC §9, "Order of the answer").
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
use Performant\LaunchChecklist\Checks\WooComingSoon;

/**
 * Knows the checks and runs them. A check that throws becomes "Could not check", so one
 * failure never hides the others.
 */
final class Registry {

	/**
	 * The built-in classes, in SPEC §7 order.
	 */
	private const BUILT_INS = array(
		Noindex::class,
		Https::class,
		Tagline::class,
		SiteIcon::class,
		SampleContent::class,
		AdminEmail::class,
		Permalinks::class,
		DefaultCategory::class,
		DebugDisplay::class,
		Maintenance::class,
		WooComingSoon::class,
	);

	/**
	 * The checks after the perflaunch_checks filter: the built-ins still offered come first in
	 * SPEC §7 order, then the added checks in the filter's order. A repeated id keeps its first
	 * entry, so a built-in always wins its id. A filter that returns no array gets the built-ins.
	 *
	 * @return Check[]
	 */
	public function checks(): array {
		$offered = apply_filters( 'perflaunch_checks', $this->built_ins_list() );

		return $this->merge( is_array( $offered ) ? $offered : $this->built_ins_list() );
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
	 * The built-ins, freshly built, in SPEC §7 order.
	 *
	 * @return Check[]
	 */
	private function built_ins_list(): array {
		return array_map( static fn( string $built_in ): Check => new $built_in(), self::BUILT_INS );
	}

	/**
	 * Keeps the usable entries, built-ins first, and drops repeated ids.
	 *
	 * @param mixed[] $offered What the filter returned.
	 * @return Check[]
	 */
	private function merge( array $offered ): array {
		$usable = array_values( array_filter( $offered, fn( $entry ): bool => $this->is_usable( $entry ) ) );

		$ordered = array();
		foreach ( self::BUILT_INS as $class ) {
			$found = $this->first_of_class( $usable, $class );
			if ( null !== $found ) {
				$ordered[] = $found;
			}
		}
		foreach ( $usable as $check ) {
			if ( ! in_array( get_class( $check ), self::BUILT_INS, true ) ) {
				$ordered[] = $check;
			}
		}

		$kept = array();
		foreach ( $ordered as $check ) {
			if ( ! isset( $kept[ $check->id() ] ) ) {
				$kept[ $check->id() ] = $check;
			}
		}

		return array_values( $kept );
	}

	/**
	 * A Check whose id is a non-empty key that the ignore form can store, and whose id() and
	 * label() do not throw. Anything else cannot have a row.
	 *
	 * @param mixed $entry A filter entry.
	 */
	private function is_usable( mixed $entry ): bool {
		if ( ! $entry instanceof Check ) {
			return false;
		}

		try {
			$id = $entry->id();
			$entry->label();
		} catch ( \Throwable $e ) {
			return false;
		}

		return '' !== $id && sanitize_key( $id ) === $id;
	}

	/**
	 * The first entry that is exactly the given built-in class, or null.
	 *
	 * @param Check[] $checks The usable entries.
	 * @param string  $built_in A built-in class name.
	 */
	private function first_of_class( array $checks, string $built_in ): ?Check {
		foreach ( $checks as $check ) {
			if ( get_class( $check ) === $built_in ) {
				return $check;
			}
		}

		return null;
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
