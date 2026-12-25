<?php
/**
 * Check 10: the site is not in Performant Maintenance Mode's maintenance or coming soon mode (SPEC §7).
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist\Checks;

use Performant\LaunchChecklist\Check;
use Performant\LaunchChecklist\Environment;
use Performant\LaunchChecklist\Result;

/**
 * Reads two options only: which plugins are active, and that plugin's mode. Its code is never loaded.
 * A missing mode counts as live, because that plugin's default is live.
 */
final class Maintenance implements Check {

	private const PLUGIN      = 'performant-maintenance-mode/performant-maintenance-mode.php';
	private const SETTINGS    = 'perfmaint_settings';
	private const SCREEN_SLUG = 'performant-maintenance-mode';

	/**
	 * Check id.
	 */
	public function id(): string {
		return 'maintenance';
	}

	/**
	 * Check label.
	 */
	public function label(): string {
		return __( 'Maintenance mode', 'performant-launch-checklist' );
	}

	/**
	 * Look at Maintenance Mode's state.
	 *
	 * @param Environment $env The environment.
	 */
	public function run( Environment $env ): Result {
		unset( $env );

		if ( ! $this->is_active() ) {
			return Result::not_checked(
				__( 'Performant Maintenance Mode is not installed or not active.', 'performant-launch-checklist' )
			);
		}

		$settings = get_option( self::SETTINGS, false );
		if ( false === $settings || ( is_array( $settings ) && ! array_key_exists( 'mode', $settings ) ) ) {
			return Result::pass();
		}

		if ( ! is_array( $settings ) || ! is_string( $settings['mode'] ) ) {
			return Result::error( __( "Could not read Maintenance Mode's setting.", 'performant-launch-checklist' ) );
		}

		return $this->for_mode( $settings['mode'] );
	}

	/**
	 * Whether Maintenance Mode is active on this site or, on multisite, network-wide.
	 */
	private function is_active(): bool {
		if ( in_array( self::PLUGIN, (array) get_option( 'active_plugins', array() ), true ) ) {
			return true;
		}

		return is_multisite()
			&& array_key_exists( self::PLUGIN, (array) get_site_option( 'active_sitewide_plugins', array() ) );
	}

	/**
	 * The result for one known mode.
	 *
	 * @param string $mode Mode from Maintenance Mode's settings.
	 */
	private function for_mode( string $mode ): Result {
		switch ( $mode ) {
			case 'live':
				return Result::pass();
			case 'maintenance':
				$cause = __( 'Visitors see the maintenance page.', 'performant-launch-checklist' );
				break;
			case 'coming-soon':
				$cause = __( 'Visitors see the coming soon page.', 'performant-launch-checklist' );
				break;
			default:
				return Result::error( __( "Could not read Maintenance Mode's setting.", 'performant-launch-checklist' ) );
		}

		return Result::fix(
			$cause,
			admin_url( 'options-general.php?page=' . self::SCREEN_SLUG ),
			__( 'Settings → Maintenance Mode', 'performant-launch-checklist' )
		);
	}
}
