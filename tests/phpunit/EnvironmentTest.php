<?php
/**
 * Environment (SPEC §9, flow 2).
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist\Tests;

use Performant\LaunchChecklist\Environment;
use Performant\LaunchChecklist\Tests\Lab\LaunchSite;
use WP_UnitTestCase;

/**
 * Covers Environment.
 */
class EnvironmentTest extends WP_UnitTestCase {

	/**
	 * Type => expected answers for noindex, https, debug-display.
	 */
	public function environments(): array {
		return array(
			'production'  => array( 'production', false, false, false ),
			'staging'     => array( 'staging', true, false, false ),
			'development' => array( 'development', true, true, true ),
			'local'       => array( 'local', true, true, true ),
		);
	}

	/**
	 * Each type gives the answers in the table.
	 *
	 * @dataProvider environments
	 *
	 * @param string $type          Type.
	 * @param bool   $noindex       Expected for noindex.
	 * @param bool   $https         Expected for https.
	 * @param bool   $debug_display Expected for debug-display.
	 */
	public function test_expects_matches_the_table( string $type, bool $noindex, bool $https, bool $debug_display ) {
		$env = LaunchSite::env( $type );
		$this->assertSame( $type, $env->type() );
		$this->assertSame( $noindex, $env->expects( 'noindex' ) );
		$this->assertSame( $https, $env->expects( 'https' ) );
		$this->assertSame( $debug_display, $env->expects( 'debug-display' ) );
	}

	public function test_woo_coming_soon_is_expected_off_production() {
		foreach ( array( 'staging', 'development', 'local' ) as $type ) {
			$this->assertTrue( LaunchSite::env( $type )->expects( 'woo-coming-soon' ) );
		}
		$this->assertFalse( LaunchSite::env( 'production' )->expects( 'woo-coming-soon' ) );
	}

	public function test_every_other_check_is_never_expected() {
		foreach ( array( 'production', 'staging', 'development', 'local' ) as $type ) {
			$this->assertFalse( LaunchSite::env( $type )->expects( 'tagline' ) );
		}
	}

	public function test_an_unknown_word_counts_as_production() {
		$env = new Environment( 'banana' );
		$this->assertSame( 'production', $env->type() );
		$this->assertFalse( $env->expects( 'noindex' ) );
	}

	public function test_debug_flags_are_kept() {
		$env = LaunchSite::env( 'local', true, false );
		$this->assertTrue( $env->debug() );
		$this->assertFalse( $env->debug_display() );
	}

	public function test_from_wordpress_reads_the_site() {
		$env = Environment::from_wordpress();
		$this->assertSame( wp_get_environment_type(), $env->type() );
	}
}
