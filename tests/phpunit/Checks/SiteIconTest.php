<?php
/**
 * Site icon check.
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist\Tests\Checks;

use Performant\LaunchChecklist\Checks\SiteIcon;
use Performant\LaunchChecklist\Result;
use Performant\LaunchChecklist\Tests\Lab\LaunchSite;
use WP_UnitTestCase;

/**
 * Covers Checks\SiteIcon.
 */
class SiteIconTest extends WP_UnitTestCase {

	/**
	 * No icon is a fix.
	 */
	public function test_no_icon_is_fix(): void {
		$result = ( new SiteIcon() )->run( LaunchSite::env( 'production' ) );
		$this->assertSame( Result::FIX, $result->state() );
	}

	/**
	 * An icon passes.
	 */
	public function test_icon_passes(): void {
		$id = self::factory()->attachment->create_upload_object( DIR_TESTDATA . '/images/test-image.png' );
		update_option( 'site_icon', $id );
		$result = ( new SiteIcon() )->run( LaunchSite::env( 'production' ) );
		$this->assertSame( Result::PASS, $result->state() );
	}
}
