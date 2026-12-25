<?php
/**
 * The top line of the answer (SPEC §8 flow 1, §6.5).
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist;

/**
 * Counts fixes only: "Could not check" and "Not checked" are neither fixes nor passes.
 */
final class Summary {

	private const ORDER = array(
		Result::FIX,
		Result::ERROR,
		Result::EXPECTED,
		Result::IGNORED,
		Result::PASS,
		Result::NOT_CHECKED,
	);

	/**
	 * How many results are fixes.
	 *
	 * @param array<string, Result> $results Results by id.
	 */
	public function count_fixes( array $results ): int {
		return count( array_filter( $results, static fn( Result $r ): bool => Result::FIX === $r->state() ) );
	}

	/**
	 * The first line. It says "ten" only when ten checks ran (§6.5: never say more than it looked at).
	 *
	 * @param array<string, Result> $results Results by id.
	 */
	public function headline( array $results ): string {
		$fixes = $this->count_fixes( $results );

		if ( 0 === $fixes ) {
			return 10 === count( $results )
				? __( 'None of the ten checks needs fixing', 'performant-launch-checklist' )
				: __( 'None of the checks needs fixing', 'performant-launch-checklist' );
		}

		/* translators: %d: number of fixes. */
		return sprintf( _n( '%d thing to fix', '%d things to fix', $fixes, 'performant-launch-checklist' ), $fixes );
	}

	/**
	 * The second line, shown when nothing needs fixing.
	 *
	 * @param array<string, Result> $results Results by id.
	 */
	public function note( array $results ): string {
		return 0 === $this->count_fixes( $results ) ? __( 'This list is not everything', 'performant-launch-checklist' ) : '';
	}

	/**
	 * Fixes first, then "Could not check", expected, ignored, pass, not checked; Registry order inside each group.
	 *
	 * @param array<string, Result> $results Results by id, in Registry order.
	 * @return array<string, Result>
	 */
	public function sorted( array $results ): array {
		$sorted = array();
		foreach ( self::ORDER as $state ) {
			foreach ( $results as $id => $result ) {
				if ( $state === $result->state() ) {
					$sorted[ $id ] = $result;
				}
			}
		}

		return $sorted;
	}
}
