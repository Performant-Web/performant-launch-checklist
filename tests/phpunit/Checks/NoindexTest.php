<?php
/**
 * Noindex check.
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist\Tests\Checks;

use Performant\LaunchChecklist\Checks\Noindex;
use Performant\LaunchChecklist\Result;
use Performant\LaunchChecklist\Tests\Lab\LaunchSite;
use WP_UnitTestCase;

/**
 * Covers Checks\Noindex.
 */
class NoindexTest extends WP_UnitTestCase {

	/**
	 * Visible site passes.
	 */
	public function test_visible_passes(): void {
		update_option( 'blog_public', '1' );
		$this->assertSame( Result::PASS, ( new Noindex() )->run( LaunchSite::env( 'production' ) )->state() );
	}

	/**
	 * Hidden production site is a fix.
	 */
	public function test_hidden_on_production_is_fix(): void {
		update_option( 'blog_public', '0' );
		$result = ( new Noindex() )->run( LaunchSite::env( 'production' ) );
		$this->assertSame( Result::FIX, $result->state() );
		$this->assertStringContainsString( 'SEO plugin', $result->cause() );
		$this->assertSame( admin_url( 'options-reading.php' ), $result->link() );
	}

	/**
	 * Hidden staging site is expected.
	 */
	public function test_hidden_on_staging_is_expected(): void {
		update_option( 'blog_public', '0' );
		$result = ( new Noindex() )->run( LaunchSite::env( 'staging' ) );
		$this->assertSame( Result::EXPECTED, $result->state() );
		$this->assertSame( 'Expected on a staging site', $result->cause() );
	}
}
