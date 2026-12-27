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
	 * The first line. It names the number of checks that ran, so it never says more than it looked at (§6.5).
	 *
	 * @param array<string, Result> $results Results by id.
	 */
	public function headline( array $results ): string {
		$fixes = $this->count_fixes( $results );

		if ( 0 === $fixes ) {
			return $this->none_needs_fixing( count( $results ) );
		}

		/* translators: %d: number of fixes. */
		return sprintf( _n( '%d thing to fix', '%d things to fix', $fixes, 'performant-launch-checklist' ), $fixes );
	}

	/**
	 * "None of the eleven checks needs fixing", or "No checks ran" when a filter removed them all.
	 *
	 * @param int $count How many checks ran.
	 */
	private function none_needs_fixing( int $count ): string {
		if ( 0 === $count ) {
			return __( 'No checks ran', 'performant-launch-checklist' );
		}

		$word = $this->count_word( $count );
		/* translators: %s: how many checks ran, in words (one to twenty) or digits. */
		return sprintf( _n( 'None of the %s check needs fixing', 'None of the %s checks needs fixing', $count, 'performant-launch-checklist' ), $word );
	}

	/**
	 * One to twenty in words, each its own translatable string; digits above twenty.
	 *
	 * @param int $count How many checks ran.
	 */
	private function count_word( int $count ): string {
		$words = array(
			1  => __( 'one', 'performant-launch-checklist' ),
			2  => __( 'two', 'performant-launch-checklist' ),
			3  => __( 'three', 'performant-launch-checklist' ),
			4  => __( 'four', 'performant-launch-checklist' ),
			5  => __( 'five', 'performant-launch-checklist' ),
			6  => __( 'six', 'performant-launch-checklist' ),
			7  => __( 'seven', 'performant-launch-checklist' ),
			8  => __( 'eight', 'performant-launch-checklist' ),
			9  => __( 'nine', 'performant-launch-checklist' ),
			10 => __( 'ten', 'performant-launch-checklist' ),
			11 => __( 'eleven', 'performant-launch-checklist' ),
			12 => __( 'twelve', 'performant-launch-checklist' ),
			13 => __( 'thirteen', 'performant-launch-checklist' ),
			14 => __( 'fourteen', 'performant-launch-checklist' ),
			15 => __( 'fifteen', 'performant-launch-checklist' ),
			16 => __( 'sixteen', 'performant-launch-checklist' ),
			17 => __( 'seventeen', 'performant-launch-checklist' ),
			18 => __( 'eighteen', 'performant-launch-checklist' ),
			19 => __( 'nineteen', 'performant-launch-checklist' ),
			20 => __( 'twenty', 'performant-launch-checklist' ),
		);

		return $words[ $count ] ?? (string) $count;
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
