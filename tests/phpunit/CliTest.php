<?php
/**
 * Covers SPEC F5, §8 flow 5, §10.
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist\Tests;

use Performant\LaunchChecklist\Cli;
use Performant\LaunchChecklist\Ignored;
use Performant\LaunchChecklist\Registry;
use Performant\LaunchChecklist\Result;
use Performant\LaunchChecklist\Tests\Lab\LaunchSite;
use WP_UnitTestCase;

require_once __DIR__ . '/FakeCheck.php';

/**
 * The logic behind `wp performant-launch check`.
 */
class CliTest extends WP_UnitTestCase {

	public function test_all_pass_exits_zero() {
		$results = array();
		foreach ( ( new Registry() )->ids() as $id ) {
			$results[ $id ] = Result::pass();
		}

		$this->assertSame( 0, ( new Cli() )->exit_code( $results ) );
	}

	public function test_noindex_on_production_is_a_fix_and_exits_one() {
		update_option( 'blog_public', '0' );
		$results = ( new Registry() )->run( LaunchSite::env( 'production' ), new Ignored() );

		$this->assertSame( 1, ( new Cli() )->exit_code( $results ) );
		$this->assertSame( Result::FIX, $results['noindex']->state() );
	}

	public function test_ignored_noindex_exits_zero_for_it() {
		update_option( 'blog_public', '0' );
		$ignored = new Ignored();
		$ignored->add( 'noindex', ( new Registry() )->ids() );
		$results = ( new Registry() )->run( LaunchSite::env( 'production' ), $ignored );

		$this->assertSame( Result::IGNORED, $results['noindex']->state() );
		$this->assertSame( 0, ( new Cli() )->exit_code( array( 'noindex' => $results['noindex'] ) ) );
	}

	public function test_report_has_a_row_per_check_in_registry_order() {
		$results = ( new Registry() )->run( LaunchSite::env( 'production' ), new Ignored() );
		$rows    = ( new Cli() )->report( $results );

		$this->assertCount( 11, $rows );
		$this->assertSame( ( new Registry() )->ids(), array_column( $rows, 'id' ) );
		foreach ( $rows as $row ) {
			$this->assertSame( array( 'id', 'label', 'state', 'cause' ), array_keys( $row ) );
			$this->assertNotSame( '', $row['label'] );
		}
	}

	public function test_an_added_check_is_a_row_after_the_built_ins_and_can_fail_the_exit_code() {
		$ten = ( new Registry() )->ids();
		add_filter(
			'perflaunch_checks',
			static function ( array $checks ): array {
				$checks[] = new FakeCheck( 'added', Result::fix( 'Added needs a fix.' ) );
				return $checks;
			}
		);
		$results = ( new Registry() )->run( LaunchSite::env( 'production' ), new Ignored() );
		$rows    = ( new Cli() )->report( $results );

		$this->assertCount( 12, $rows );
		$this->assertSame( array_merge( $ten, array( 'added' ) ), array_column( $rows, 'id' ) );
		$this->assertSame( 1, ( new Cli() )->exit_code( $results ) );
	}

	public function test_an_added_passing_check_keeps_exit_zero() {
		$results = array();
		foreach ( ( new Registry() )->ids() as $id ) {
			$results[ $id ] = Result::pass();
		}
		$results['added'] = Result::pass();

		$this->assertCount( 12, ( new Cli() )->report( $results ) );
		$this->assertSame( 0, ( new Cli() )->exit_code( $results ) );
	}

	public function test_no_request_is_made() {
		$called = false;
		add_filter(
			'pre_http_request',
			static function ( $pre ) use ( &$called ) {
				$called = true;
				return $pre;
			}
		);

		$cli     = new Cli();
		$results = ( new Registry() )->run( LaunchSite::env( 'production' ), new Ignored() );
		$cli->report( $results );
		$cli->exit_code( $results );

		$this->assertFalse( $called, 'A request was attempted.' );
	}
}
