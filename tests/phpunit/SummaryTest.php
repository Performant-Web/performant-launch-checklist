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

	public function test_the_line_does_not_say_ten_when_the_count_changed() {
		$results = array_slice( $this->ten(), 0, 9 );

		$this->assertSame( 'None of the checks needs fixing', ( new Summary() )->headline( $results ) );
	}
}
