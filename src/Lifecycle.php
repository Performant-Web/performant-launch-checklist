<?php
/**
 * Activation, deactivation and uninstall (SPEC §14). Nothing here runs on a normal page load.
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist;

/**
 * Lifecycle hooks. OPTIONS lists everything the plugin stores, so uninstall walks one list and a
 * later option is added in one place (CORE C12). uninstall.php loads this file directly, because
 * the plugin is not booted when it runs.
 */
final class Lifecycle {

	/**
	 * Every option the plugin writes. Not autoloaded; the first "Ignore this one" creates the ignore
	 * list, and ticking "keep data" creates KEEP_DATA.
	 */
	private const OPTIONS = array( 'perflaunch_ignored', self::KEEP_DATA );

	/**
	 * '1' when this site chose to keep its data on uninstall (Admin\KeepDataAction writes it).
	 */
	private const KEEP_DATA = 'perflaunch_keep_data';

	/**
	 * Activation changes nothing and shows nothing: no option, notice, redirect or transient (SPEC §6.3).
	 */
	public static function activate(): void {
		// Intentionally empty.
	}

	/**
	 * Deactivation loses nothing. The ignore list stays, so an ignored check is still ignored after
	 * reactivation. There is no scheduled event to clear (SPEC §6.4).
	 */
	public static function deactivate(): void {
		// Intentionally empty.
	}

	/**
	 * Removes what the plugin stored, on each site that did not choose to keep it. Multisite keeps
	 * its ignore list and its choice per site, so every site is visited and asked.
	 */
	public static function uninstall(): void {
		if ( ! is_multisite() ) {
			self::delete_options();
			return;
		}

		$site_ids = get_sites(
			array(
				'fields' => 'ids',
				'number' => 0,
			)
		);
		foreach ( $site_ids as $site_id ) {
			switch_to_blog( (int) $site_id );
			self::delete_options();
			restore_current_blog();
		}
	}

	/**
	 * Deletes every option in OPTIONS on the current site, unless the site ticked "keep data":
	 * then the ignore list and the choice both stay.
	 */
	private static function delete_options(): void {
		if ( '1' === get_option( self::KEEP_DATA ) ) {
			return;
		}
		foreach ( self::OPTIONS as $option ) {
			delete_option( $option );
		}
	}
}
