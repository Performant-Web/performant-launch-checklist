<?php
/**
 * The per-site list of ignored checks (SPEC §9, flow 3).
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist\Tests;

use Performant\LaunchChecklist\Environment;
use Performant\LaunchChecklist\Ignored;
use Performant\LaunchChecklist\Lifecycle;
use Performant\LaunchChecklist\Registry;
use Performant\LaunchChecklist\Result;
use Performant\LaunchChecklist\Summary;
use WP_UnitTestCase;

require_once __DIR__ . '/FakeCheck.php';

/**
 * Covers Ignored.
 */
class IgnoredTest extends WP_UnitTestCase {

	private const OPTION = 'perflaunch_ignored';

	private const KNOWN = array( 'noindex', 'https', 'tagline' );

	/**
	 * Returned by get_option() when the option is absent.
	 */
	private const MISSING = '__perflaunch_missing__';

	public function tear_down() {
		remove_all_filters( 'perflaunch_checks' );
		parent::tear_down();
	}

	public function test_add_a_known_id_then_has_is_true() {
		$ignored = new Ignored();

		$this->assertTrue( $ignored->add( 'tagline', self::KNOWN ) );

		$this->assertTrue( $ignored->has( 'tagline' ) );
		$this->assertSame( array( 'tagline' ), $ignored->all() );
	}

	public function test_the_option_is_not_autoloaded() {
		( new Ignored() )->add( 'tagline', self::KNOWN );

		global $wpdb;
		// A fixed query on the option name; the autoload flag is what this asserts, not a cache-visible value.
		$autoload = $wpdb->get_var( $wpdb->prepare( "SELECT autoload FROM {$wpdb->options} WHERE option_name = %s", self::OPTION ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		// WordPress 6.6+ writes 'off' or 'auto-off' for "not autoloaded"; the on-values are the ones to refuse.
		$this->assertNotContains( $autoload, array( 'yes', 'on', 'auto', 'auto-on' ) );
	}

	public function test_an_unknown_id_is_refused_and_stores_nothing() {
		$ignored = new Ignored();

		$this->assertFalse( $ignored->add( 'not-a-check', self::KNOWN ) );

		$this->assertFalse( $ignored->has( 'not-a-check' ) );
		$this->assertSame( array(), $ignored->all() );
		$this->assertSame( self::MISSING, get_option( self::OPTION, self::MISSING ) );
	}

	public function test_the_list_is_sorted_and_unique() {
		$ignored = new Ignored();

		$ignored->add( 'tagline', self::KNOWN );
		$ignored->add( 'https', self::KNOWN );
		$ignored->add( 'tagline', self::KNOWN );

		$this->assertSame( array( 'https', 'tagline' ), $ignored->all() );
	}

	public function test_remove_takes_an_id_off_the_list() {
		$ignored = new Ignored();
		$ignored->add( 'https', self::KNOWN );
		$ignored->add( 'tagline', self::KNOWN );

		$this->assertTrue( $ignored->remove( 'https' ) );

		$this->assertFalse( $ignored->has( 'https' ) );
		$this->assertSame( array( 'tagline' ), $ignored->all() );
	}

	public function test_remove_of_an_id_not_on_the_list_returns_false() {
		$this->assertFalse( ( new Ignored() )->remove( 'https' ) );
	}

	public function test_removing_the_last_id_deletes_the_option() {
		$ignored = new Ignored();
		$ignored->add( 'tagline', self::KNOWN );

		$ignored->remove( 'tagline' );

		$this->assertSame( self::MISSING, get_option( self::OPTION, self::MISSING ) );
	}

	public function test_a_stale_id_has_no_row_is_not_counted_and_stays_stored() {
		$env          = new Environment( 'production' );
		$fixes_before = ( new Summary() )->count_fixes( ( new Registry() )->run( $env, new Ignored() ) );

		$ignored = new Ignored();
		$this->assertTrue( $ignored->add( 'gone', array( 'gone' ) ) );

		$results = ( new Registry() )->run( $env, $ignored );
		$this->assertArrayNotHasKey( 'gone', $results );
		$this->assertSame( $fixes_before, ( new Summary() )->count_fixes( $results ) );

		$ignored->add( 'tagline', self::KNOWN );
		$ignored->remove( 'tagline' );
		$this->assertSame( array( 'gone' ), $ignored->all() );
	}

	public function test_a_stale_id_reads_ignored_once_the_check_is_registered_again() {
		( new Ignored() )->add( 'gone', array( 'gone' ) );
		add_filter(
			'perflaunch_checks',
			static function ( array $checks ): array {
				$checks[] = new FakeCheck( 'gone', Result::fix( 'Gone needs a fix.' ) );
				return $checks;
			}
		);

		$results = ( new Registry() )->run( new Environment( 'production' ), new Ignored() );

		$this->assertSame( Result::IGNORED, $results['gone']->state() );
		remove_all_filters( 'perflaunch_checks' );
	}

	public function test_the_list_survives_deactivation_and_activation() {
		( new Ignored() )->add( 'tagline', self::KNOWN );

		Lifecycle::deactivate();
		Lifecycle::activate();

		$this->assertTrue( ( new Ignored() )->has( 'tagline' ) );
	}

	public function test_multisite_an_id_ignored_on_one_site_is_not_ignored_on_another() {
		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'Needs multisite: runs in the multisite run of bin/check.' );
		}

		$first  = get_current_blog_id();
		$second = self::factory()->blog->create();

		switch_to_blog( $second );
		( new Ignored() )->add( 'tagline', self::KNOWN );
		restore_current_blog();

		$this->assertFalse( ( new Ignored() )->has( 'tagline' ) );
		switch_to_blog( $second );
		$this->assertTrue( ( new Ignored() )->has( 'tagline' ) );
		restore_current_blog();
		$this->assertSame( $first, get_current_blog_id() );
	}
}
