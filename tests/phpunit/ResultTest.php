<?php
/**
 * Result (SPEC §9).
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist\Tests;

use Performant\LaunchChecklist\Result;
use WP_UnitTestCase;

/**
 * Covers Result.
 */
class ResultTest extends WP_UnitTestCase {

	public function test_each_named_constructor_gives_its_state() {
		$this->assertSame( 'pass', Result::pass()->state() );
		$this->assertSame( 'fix', Result::fix( 'c', '/l', 'Go' )->state() );
		$this->assertSame( 'expected', Result::expected( 'c' )->state() );
		$this->assertSame( 'not_checked', Result::not_checked( 'c' )->state() );
		$this->assertSame( 'error', Result::error( 'c' )->state() );
	}

	public function test_fix_carries_cause_and_link() {
		$result = Result::fix( 'Hidden', 'options-reading.php', 'Open Reading' );
		$this->assertSame( 'Hidden', $result->cause() );
		$this->assertSame( 'options-reading.php', $result->link() );
		$this->assertSame( 'Open Reading', $result->link_label() );
	}

	public function test_with_state_ignored_keeps_cause_and_link_and_leaves_the_original() {
		$fix     = Result::fix( 'Hidden', 'options-reading.php', 'Open Reading' );
		$ignored = $fix->with_state( 'ignored' );

		$this->assertSame( 'ignored', $ignored->state() );
		$this->assertSame( 'Hidden', $ignored->cause() );
		$this->assertSame( 'options-reading.php', $ignored->link() );
		$this->assertSame( 'fix', $fix->state() );
	}

	public function test_with_state_rejects_an_unknown_state() {
		$this->expectException( \InvalidArgumentException::class );
		Result::pass()->with_state( 'bogus' );
	}

	public function test_learn_more_ends_in_the_check_id() {
		$result = Result::pass()->with_guide( 'noindex' );
		$this->assertStringEndsWith( '#noindex', $result->learn_more() );
		$this->assertSame( Result::guide_url( 'noindex' ), $result->learn_more() );
	}
}
