<?php
/**
 * Maintenance mode check.
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist\Tests\Checks;

use Performant\LaunchChecklist\Checks\Maintenance;
use Performant\LaunchChecklist\Result;
use Performant\LaunchChecklist\Tests\Lab\LaunchSite;
use WP_UnitTestCase;

/**
 * Covers Checks\Maintenance. Plugin state is simulated through the active_plugins option;
 * the other plugin's settings are simulated through its option. Its code is never loaded.
 */
class MaintenanceTest extends WP_UnitTestCase {

	private const PLUGIN = 'performant-maintenance-mode/performant-maintenance-mode.php';

	/**
	 * Undo the plugin state for the next test.
	 */
	public function tear_down(): void {
		delete_option( 'active_plugins' );
		delete_option( 'perfmaint_settings' );
		parent::tear_down();
	}

	/**
	 * Run the check.
	 */
	private function run_check(): Result {
		return ( new Maintenance() )->run( LaunchSite::env( 'production' ) );
	}

	/**
	 * Mark Maintenance Mode as active, as WordPress records it.
	 */
	private function activate(): void {
		update_option( 'active_plugins', array( self::PLUGIN ) );
	}

	/**
	 * Set Maintenance Mode's mode the way that plugin stores it.
	 *
	 * @param string $mode Mode value.
	 */
	private function set_mode( string $mode ): void {
		update_option( 'perfmaint_settings', array( 'mode' => $mode ) );
	}

	/**
	 * Not active: not checked, whatever its option says.
	 */
	public function test_not_active_is_not_checked(): void {
		$this->assertSame( Result::NOT_CHECKED, $this->run_check()->state() );
	}

	/**
	 * Not active but its option is set to maintenance: still not checked.
	 */
	public function test_not_active_with_maintenance_option_is_not_checked(): void {
		$this->set_mode( 'maintenance' );
		$this->assertSame( Result::NOT_CHECKED, $this->run_check()->state() );
	}

	/**
	 * Active and in maintenance: fix, with the maintenance wording and a link to its screen.
	 */
	public function test_active_maintenance_is_fix(): void {
		$this->activate();
		$this->set_mode( 'maintenance' );

		$result = $this->run_check();
		$this->assertSame( Result::FIX, $result->state() );
		$this->assertStringContainsString( 'maintenance page', $result->cause() );
		$this->assertSame( admin_url( 'options-general.php?page=performant-maintenance-mode' ), $result->link() );
		$this->assertSame( 'Settings → Maintenance Mode', $result->link_label() );
	}

	/**
	 * Active and coming soon: fix, with the coming soon wording.
	 */
	public function test_active_coming_soon_is_fix(): void {
		$this->activate();
		$this->set_mode( 'coming-soon' );

		$result = $this->run_check();
		$this->assertSame( Result::FIX, $result->state() );
		$this->assertStringContainsString( 'coming soon page', $result->cause() );
	}

	/**
	 * Active and live: pass.
	 */
	public function test_active_live_passes(): void {
		$this->activate();
		$this->set_mode( 'live' );

		$this->assertSame( Result::PASS, $this->run_check()->state() );
	}

	/**
	 * Active with no settings saved: that plugin's default is live, so pass.
	 */
	public function test_active_without_option_passes(): void {
		$this->activate();

		$this->assertSame( Result::PASS, $this->run_check()->state() );
	}

	/**
	 * Active with settings but no mode in them: pass, as for no option.
	 */
	public function test_active_without_mode_key_passes(): void {
		$this->activate();
		update_option( 'perfmaint_settings', array() );

		$this->assertSame( Result::PASS, $this->run_check()->state() );
	}

	/**
	 * Active with a mode this check does not know: error, not a fix.
	 */
	public function test_active_unknown_mode_is_error(): void {
		$this->activate();
		$this->set_mode( 'something-new' );

		$this->assertSame( Result::ERROR, $this->run_check()->state() );
	}

	/**
	 * Multisite: activated network-wide counts as active. Skipped on single site, where
	 * the sitewide list does not exist. Ran on: the multisite phpunit run in bin/check --gate.
	 */
	public function test_network_activated_counts_as_active(): void {
		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'Network activation exists only on multisite.' );
		}

		update_site_option( 'active_sitewide_plugins', array( self::PLUGIN => time() ) );
		$this->set_mode( 'maintenance' );

		try {
			$this->assertSame( Result::FIX, $this->run_check()->state() );
		} finally {
			delete_site_option( 'active_sitewide_plugins' );
		}
	}
}
