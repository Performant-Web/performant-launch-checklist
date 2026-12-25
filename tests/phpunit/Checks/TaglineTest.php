<?php
/**
 * Tagline check.
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist\Tests\Checks;

use Performant\LaunchChecklist\Checks\Tagline;
use Performant\LaunchChecklist\Result;
use Performant\LaunchChecklist\Tests\Lab\LaunchSite;
use WP_UnitTestCase;

/**
 * Covers Checks\Tagline.
 */
class TaglineTest extends WP_UnitTestCase {

	/**
	 * Undo the locale lab.
	 */
	public function tear_down(): void {
		LaunchSite::reset();
		parent::tear_down();
	}

	/**
	 * Run the check with a tagline.
	 *
	 * @param string $tagline Tagline.
	 */
	private function run_with( string $tagline ): Result {
		update_option( 'blogdescription', $tagline );
		return ( new Tagline() )->run( LaunchSite::env( 'production' ) );
	}

	/**
	 * English default is a fix.
	 */
	public function test_english_default_is_fix(): void {
		$this->assertSame( Result::FIX, $this->run_with( 'Just another WordPress site' )->state() );
	}

	/**
	 * The translated default is a fix.
	 */
	public function test_german_default_is_fix(): void {
		LaunchSite::locale( 'de_DE', array( 'Just another WordPress site' => 'Noch eine WordPress-Website' ) );
		$this->assertSame( Result::FIX, $this->run_with( ' Noch eine WordPress-Website ' )->state() );
	}

	/**
	 * Core's populate_options() no longer sets the default tagline, so a fresh install passes.
	 *
	 * The English default stays in the check only for sites installed before that change.
	 */
	public function test_fresh_install_tagline_is_core_default_and_passes(): void {
		$schema = (string) file_get_contents( ABSPATH . 'wp-admin/includes/schema.php' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$this->assertMatchesRegularExpression( "/'blogdescription'\s*=>\s*'',/", $schema );
		$this->assertSame( Result::PASS, $this->run_with( '' )->state() );
	}

	/**
	 * Empty passes.
	 */
	public function test_empty_passes(): void {
		$this->assertSame( Result::PASS, $this->run_with( '' )->state() );
	}

	/**
	 * Own tagline passes.
	 */
	public function test_custom_passes(): void {
		$this->assertSame( Result::PASS, $this->run_with( 'My shop' )->state() );
	}
}
