<?php
/**
 * Covers SPEC §6.2 and §10.
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist\Tests;

use Performant\LaunchChecklist\Environment;
use Performant\LaunchChecklist\Ignored;
use Performant\LaunchChecklist\Registry;
use WP_UnitTestCase;

/**
 * A run sends no request and stays within its query budget.
 */
class NoRequestsTest extends WP_UnitTestCase {

	public function test_run_never_reaches_pre_http_request() {
		$called = false;
		add_filter(
			'pre_http_request',
			static function ( $pre ) use ( &$called ) {
				$called = true;
				return $pre;
			}
		);

		( new Registry() )->run( Environment::from_wordpress(), new Ignored() );

		$this->assertFalse( $called, 'A request was attempted.' );
	}

	public function test_run_adds_at_most_four_queries() {
		global $wpdb;
		$registry = new Registry();
		$env      = Environment::from_wordpress();
		$ignored  = new Ignored();
		$registry->run( $env, $ignored ); // Primes options and caches.

		$before = $wpdb->num_queries;
		$registry->run( $env, $ignored );

		$this->assertLessThanOrEqual( 4, $wpdb->num_queries - $before );
	}

	public function test_run_with_added_check_never_reaches_pre_http_request() {
		add_filter(
			'perflaunch_checks',
			static fn( array $checks ): array => array_merge( $checks, array( new SampleAddedCheck() ) )
		);
		$called = false;
		add_filter(
			'pre_http_request',
			static function ( $pre ) use ( &$called ) {
				$called = true;
				return $pre;
			}
		);

		( new Registry() )->run( Environment::from_wordpress(), new Ignored() );

		$this->assertFalse( $called, 'A request was attempted.' );
	}

	public function test_run_with_added_check_adds_at_most_four_queries() {
		global $wpdb;
		add_filter(
			'perflaunch_checks',
			static fn( array $checks ): array => array_merge( $checks, array( new SampleAddedCheck() ) )
		);
		$registry = new Registry();
		$env      = Environment::from_wordpress();
		$ignored  = new Ignored();
		$registry->run( $env, $ignored ); // Primes options and caches.

		$before = $wpdb->num_queries;
		$registry->run( $env, $ignored );

		$this->assertLessThanOrEqual( 4, $wpdb->num_queries - $before );
	}

	public function tear_down() {
		remove_all_filters( 'perflaunch_checks' );
		parent::tear_down();
	}
}
