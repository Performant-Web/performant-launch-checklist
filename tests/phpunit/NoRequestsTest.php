<?php
/**
 * Covers SPEC §6.2 and §10.
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist\Tests;

use Performant\LaunchChecklist\Admin\Screen;
use Performant\LaunchChecklist\Environment;
use Performant\LaunchChecklist\Ignored;
use Performant\LaunchChecklist\Registry;
use Performant\LaunchChecklist\VisitorResult;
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

	/**
	 * Print the screen with a stored result and two picked pages.
	 */
	private function open_screen(): void {
		$page  = self::factory()->post->create( array( 'post_type' => 'page' ) );
		$store = new VisitorResult();
		$store->save_pages( array( $page ) );
		$store->save_result(
			time(),
			array(
				array( 'id' => 0, 'status' => 200, 'noindex' => false, 'mixed' => false ), // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing
				array( 'id' => $page, 'status' => 0, 'noindex' => false, 'mixed' => false ), // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing
			)
		);
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		ob_start();
		( new Screen() )->render();
		ob_end_clean();
	}

	public function test_opening_the_screen_with_a_stored_result_never_reaches_pre_http_request() {
		$called = false;
		add_filter(
			'pre_http_request',
			static function ( $pre ) use ( &$called ) {
				$called = true;
				return $pre;
			}
		);

		$this->open_screen();

		$this->assertFalse( $called, 'A request was attempted.' );
	}

	public function test_opening_the_screen_adds_at_most_one_query_over_the_registry_run() {
		global $wpdb;
		$this->open_screen(); // Primes the caches.

		$before = $wpdb->num_queries;
		ob_start();
		( new Screen() )->render();
		ob_end_clean();
		$screen = $wpdb->num_queries - $before;

		$before = $wpdb->num_queries;
		( new Registry() )->run( Environment::from_wordpress(), new Ignored() );
		$registry = $wpdb->num_queries - $before;

		$this->assertLessThanOrEqual( 1, $screen - $registry );
	}

	public function tear_down() {
		remove_all_filters( 'perflaunch_checks' );
		parent::tear_down();
	}
}
