<?php
/**
 * Permalinks check.
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist\Tests\Checks;

use Performant\LaunchChecklist\Checks\Permalinks;
use Performant\LaunchChecklist\Result;
use Performant\LaunchChecklist\Tests\Lab\LaunchSite;
use WP_UnitTestCase;

/**
 * Covers Checks\Permalinks.
 */
class PermalinksTest extends WP_UnitTestCase {

	/**
	 * Plain is a fix.
	 */
	public function test_plain_is_fix(): void {
		update_option( 'permalink_structure', '' );
		$this->assertSame( Result::FIX, ( new Permalinks() )->run( LaunchSite::env( 'production' ) )->state() );
	}

	/**
	 * Postname passes.
	 */
	public function test_postname_passes(): void {
		update_option( 'permalink_structure', '/%postname%/' );
		$this->assertSame( Result::PASS, ( new Permalinks() )->run( LaunchSite::env( 'production' ) )->state() );
	}
}
