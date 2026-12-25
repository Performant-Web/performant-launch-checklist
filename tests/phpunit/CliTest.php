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

	public function test_report_has_ten_rows_in_registry_order() {
		$results = ( new Registry() )->run( LaunchSite::env( 'production' ), new Ignored() );
		$rows    = ( new Cli() )->report( $results );

		$this->assertCount( 10, $rows );
		$this->assertSame( ( new Registry() )->ids(), array_column( $rows, 'id' ) );
		foreach ( $rows as $row ) {
			$this->assertSame( array( 'id', 'label', 'state', 'cause' ), array_keys( $row ) );
			$this->assertNotSame( '', $row['label'] );
		}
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
