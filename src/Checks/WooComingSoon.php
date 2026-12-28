<?php
/**
 * Check 11: WooCommerce's Coming soon mode is off (SPEC §7, §15.7).
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist\Checks;

use Performant\LaunchChecklist\Check;
use Performant\LaunchChecklist\Environment;
use Performant\LaunchChecklist\Result;

/**
 * Reads options only: which plugins are active and WooCommerce's two Coming soon options.
 * WooCommerce's code is never loaded or called. A missing option counts as live, as WooCommerce treats it.
 */
final class WooComingSoon implements Check {

	private const PLUGIN      = 'woocommerce/woocommerce.php';
	private const COMING_SOON = 'woocommerce_coming_soon';
	private const STORE_ONLY  = 'woocommerce_store_pages_only';

	/**
	 * Check id.
	 */
	public function id(): string {
		return 'woo-coming-soon';
	}

	/**
	 * Check label.
	 */
	public function label(): string {
		return __( 'WooCommerce Coming soon', 'performant-launch-checklist' );
	}

	/**
	 * Look at WooCommerce's Coming soon setting.
	 *
	 * @param Environment $env The environment.
	 */
	public function run( Environment $env ): Result {
		if ( ! $this->is_active() ) {
			return Result::not_checked(
				__( 'WooCommerce is not installed or not active.', 'performant-launch-checklist' )
			);
		}

		$coming_soon = get_option( self::COMING_SOON, false );
		if ( false === $coming_soon || 'no' === $coming_soon ) {
			return Result::pass();
		}
		if ( 'yes' !== $coming_soon ) {
			return $this->unreadable();
		}

		$store_only = get_option( self::STORE_ONLY, false );
		if ( false === $store_only || 'no' === $store_only ) {
			return $this->finding( $env, __( 'Coming soon is on for the whole site, so visitors do not see it.', 'performant-launch-checklist' ) );
		}
		if ( 'yes' === $store_only ) {
			return $this->finding( $env, __( 'Coming soon is on for the store pages, so visitors do not see the shop.', 'performant-launch-checklist' ) );
		}

		return $this->unreadable();
	}

	/**
	 * Whether WooCommerce is active on this site or, on multisite, network-wide.
	 */
	private function is_active(): bool {
		if ( in_array( self::PLUGIN, (array) get_option( 'active_plugins', array() ), true ) ) {
			return true;
		}

		return is_multisite()
			&& array_key_exists( self::PLUGIN, (array) get_site_option( 'active_sitewide_plugins', array() ) );
	}

	/**
	 * "Expected" on staging, local and development; otherwise a fix linking to WooCommerce's Site visibility tab.
	 * The tab slug is confirmed from WooCommerce's source in SPEC §15.7 item 4; change both together.
	 *
	 * @param Environment $env   The environment.
	 * @param string      $cause What visitors see.
	 */
	private function finding( Environment $env, string $cause ): Result {
		if ( $env->expects( $this->id() ) ) {
			return Result::expected(
				/* translators: %s: environment type, such as staging. */
				sprintf( __( 'Expected on a %s site: WooCommerce Coming soon is on.', 'performant-launch-checklist' ), $env->type() )
			);
		}

		return Result::fix(
			$cause,
			admin_url( 'admin.php?page=wc-settings&tab=site-visibility' ),
			__( 'WooCommerce → Settings → Site visibility', 'performant-launch-checklist' )
		);
	}

	/**
	 * The result for a value this check does not know.
	 */
	private function unreadable(): Result {
		return Result::error( __( "Could not read WooCommerce's Coming soon setting.", 'performant-launch-checklist' ) );
	}
}
