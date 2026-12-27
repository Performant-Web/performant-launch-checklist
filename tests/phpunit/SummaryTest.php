<?php
/**
 * Covers Summary.
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist\Tests;

use Performant\LaunchChecklist\Result;
use Performant\LaunchChecklist\Summary;
use WP_UnitTestCase;

/**
 * The top line and the order.
 */
class SummaryTest extends WP_UnitTestCase {

	/**
	 * Ten results, all pass except the given ones.
	 *
	 * @param array<string, Result> $over Replacements by id.
	 * @return array<string, Result>
	 */
	private function ten( array $over = array() ): array {
		$results = array();
		foreach ( range( 1, 10 ) as $n ) {
			$results[ "c$n" ] = Result::pass();
		}
		return array_merge( $results, $over );
	}

	public function test_all_pass_gives_the_two_lines() {
		$summary = new Summary();
		$results = $this->ten();

		$this->assertSame( 'None of the ten checks needs fixing', $summary->headline( $results ) );
		$this->assertSame( 'This list is not everything', $summary->note( $results ) );
	}

	public function test_two_fixes_come_first_and_are_counted() {
		$summary = new Summary();
		$over    = array(
			'c7' => Result::fix( 'a' ),
			'c9' => Result::fix( 'b' ),
		);
		$results = $this->ten( $over );

		$this->assertSame( '2 things to fix', $summary->headline( $results ) );
		$this->assertSame( array( 'c7', 'c9' ), array_slice( array_keys( $summary->sorted( $results ) ), 0, 2 ) );
	}

	public function test_one_fix_is_singular() {
		$this->assertSame( '1 thing to fix', ( new Summary() )->headline( $this->ten( array( 'c1' => Result::fix( 'a' ) ) ) ) );
	}

	public function test_not_checked_and_errors_are_not_counted() {
		$summary = new Summary();
		$over    = array(
			'c10' => Result::not_checked( 'x' ),
			'c3'  => Result::error( 'y' ),
		);
		$results = $this->ten( $over );

		$this->assertSame( 0, $summary->count_fixes( $results ) );
		$this->assertSame( 'c3', array_key_first( $summary->sorted( $results ) ) );
		$this->assertSame( 'c10', array_key_last( $summary->sorted( $results ) ) );
	}

	/**
	 * Builds $count passing results.
	 *
	 * @param int $count How many.
	 * @return array<string, Result>
	 */
	private function passing( int $count ): array {
		$results = array();
		foreach ( range( 1, $count ) as $n ) {
			$results[ "c$n" ] = Result::pass();
		}
		return $results;
	}

	public function test_the_count_is_said_in_words_up_to_twenty() {
		$summary = new Summary();

		$this->assertSame( 'None of the nine checks needs fixing', $summary->headline( $this->passing( 9 ) ) );
		$this->assertSame( 'None of the eleven checks needs fixing', $summary->headline( $this->passing( 11 ) ) );
		$this->assertSame( 'None of the twenty checks needs fixing', $summary->headline( $this->passing( 20 ) ) );
	}

	public function test_the_count_is_digits_above_twenty() {
		$this->assertSame( 'None of the 21 checks needs fixing', ( new Summary() )->headline( $this->passing( 21 ) ) );
	}

	public function test_one_check_uses_the_singular_form() {
		$this->assertSame( 'None of the one check needs fixing', ( new Summary() )->headline( $this->passing( 1 ) ) );
	}

	public function test_eleven_with_one_not_checked_still_says_eleven() {
		$results        = $this->passing( 10 );
		$results['c11'] = Result::not_checked( 'x' );

		$this->assertSame( 'None of the eleven checks needs fixing', ( new Summary() )->headline( $results ) );
	}

	public function test_two_fixes_among_eleven_say_digits_for_fixes() {
		$results       = $this->passing( 11 );
		$results['c1'] = Result::fix( 'a' );
		$results['c2'] = Result::fix( 'b' );

		$this->assertSame( '2 things to fix', ( new Summary() )->headline( $results ) );
	}

	public function test_no_checks_ran_says_so_and_keeps_the_note() {
		$summary = new Summary();

		$this->assertSame( 'No checks ran', $summary->headline( array() ) );
		$this->assertSame( 'This list is not everything', $summary->note( array() ) );
	}
}
