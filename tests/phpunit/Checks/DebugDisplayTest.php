<?php
/**
 * Debug display check.
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist\Tests\Checks;

use Performant\LaunchChecklist\Checks\DebugDisplay;
use Performant\LaunchChecklist\Result;
use Performant\LaunchChecklist\Tests\Lab\LaunchSite;
use WP_UnitTestCase;

/**
 * Covers Checks\DebugDisplay.
 */
class DebugDisplayTest extends WP_UnitTestCase {

	/**
	 * Debug on, display on, production: fix, with no link.
	 */
	public function test_display_on_production_is_fix(): void {
		$result = ( new DebugDisplay() )->run( LaunchSite::env( 'production', true, true ) );
		$this->assertSame( Result::FIX, $result->state() );
		$this->assertSame( '', $result->link() );
	}

	/**
	 * Debug on, display on, local: expected.
	 */
	public function test_display_on_local_is_expected(): void {
		$this->assertSame( Result::EXPECTED, ( new DebugDisplay() )->run( LaunchSite::env( 'local', true, true ) )->state() );
	}

	/**
	 * Display off passes.
	 */
	public function test_display_off_passes(): void {
		$this->assertSame( Result::PASS, ( new DebugDisplay() )->run( LaunchSite::env( 'production', true, false ) )->state() );
	}

	/**
	 * Debug off passes.
	 */
	public function test_debug_off_passes(): void {
		$this->assertSame( Result::PASS, ( new DebugDisplay() )->run( LaunchSite::env( 'production', false, true ) )->state() );
	}
}
