<?php
/**
 * WooCommerce Coming soon check.
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist\Tests\Checks;

use Performant\LaunchChecklist\Checks\WooComingSoon;
use Performant\LaunchChecklist\Result;
use Performant\LaunchChecklist\Tests\Lab\LaunchSite;
use WP_UnitTestCase;

/**
 * Covers Checks\WooComingSoon. WooCommerce is simulated through options; its code is never loaded.
 */
class WooComingSoonTest extends WP_UnitTestCase {

	private const PLUGIN = 'woocommerce/woocommerce.php';

	/**
	 * Undo the simulated state.
	 */
	public function tear_down(): void {
		delete_option( 'active_plugins' );
		delete_option( 'woocommerce_coming_soon' );
		delete_option( 'woocommerce_store_pages_only' );
		parent::tear_down();
	}

	/**
	 * Run the check.
	 *
	 * @param string $type Environment type.
	 */
	private function run_check( string $type = 'production' ): Result {
		$result = ( new WooComingSoon() )->run( LaunchSite::env( $type ) );
		$this->assertFalse( class_exists( 'WooCommerce', false ) );
		return $result;
	}

	/**
	 * Mark WooCommerce active.
	 */
	private function activate(): void {
		update_option( 'active_plugins', array( self::PLUGIN ) );
	}

	/**
	 * Set the two options.
	 *
	 * @param string $coming_soon Value for the coming soon option.
	 * @param string $store_only  Value for the store pages only option.
	 */
	private function set_mode( string $coming_soon, string $store_only = 'no' ): void {
		update_option( 'woocommerce_coming_soon', $coming_soon );
		update_option( 'woocommerce_store_pages_only', $store_only );
	}

	public function test_not_active_is_not_checked(): void {
		$this->set_mode( 'yes' );
		$this->assertSame( Result::NOT_CHECKED, $this->run_check()->state() );
	}

	public function test_option_unset_passes(): void {
		$this->activate();
		$this->assertSame( Result::PASS, $this->run_check()->state() );
	}

	public function test_off_passes(): void {
		$this->activate();
		$this->set_mode( 'no', 'yes' );
		$this->assertSame( Result::PASS, $this->run_check()->state() );
	}

	public function test_whole_site_is_fix_with_link(): void {
		$this->activate();
		$this->set_mode( 'yes', 'no' );

		$result = $this->run_check();
		$this->assertSame( Result::FIX, $result->state() );
		$this->assertStringContainsString( 'whole site', $result->cause() );
		$this->assertSame( admin_url( 'admin.php?page=wc-settings&tab=site-visibility' ), $result->link() );
	}

	public function test_store_pages_only_is_fix(): void {
		$this->activate();
		$this->set_mode( 'yes', 'yes' );

		$result = $this->run_check();
		$this->assertSame( Result::FIX, $result->state() );
		$this->assertStringContainsString( 'store pages', $result->cause() );
	}

	public function test_on_without_store_option_is_whole_site(): void {
		$this->activate();
		update_option( 'woocommerce_coming_soon', 'yes' );
		$this->assertStringContainsString( 'whole site', $this->run_check()->cause() );
	}

	public function test_non_production_types_are_expected(): void {
		$this->activate();
		$this->set_mode( 'yes' );
		foreach ( array( 'staging', 'local', 'development' ) as $type ) {
			$this->assertSame( Result::EXPECTED, $this->run_check( $type )->state() );
		}
	}

	public function test_unknown_value_is_error(): void {
		$this->activate();
		$this->set_mode( 'maybe' );
		$this->assertSame( Result::ERROR, $this->run_check()->state() );

		$this->set_mode( 'yes', 'sometimes' );
		$this->assertSame( Result::ERROR, $this->run_check()->state() );
	}

	/**
	 * Skipped on single site. Ran on: the multisite phpunit run in bin/check --gate.
	 */
	public function test_network_activated_counts_as_active(): void {
		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'Network activation exists only on multisite.' );
		}

		update_site_option( 'active_sitewide_plugins', array( self::PLUGIN => time() ) );
		$this->set_mode( 'yes' );

		try {
			$this->assertSame( Result::FIX, $this->run_check()->state() );
		} finally {
			delete_site_option( 'active_sitewide_plugins' );
		}
	}
}
