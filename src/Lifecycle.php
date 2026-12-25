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
	 * Every option the plugin writes. Not autoloaded; the first "Ignore this one" creates the ignore list.
	 */
	private const OPTIONS = array( 'perflaunch_ignored' );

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
	 * Removes what the plugin stored. Multisite keeps its ignore list per site, so every site is visited.
	 *
	 * @param bool $keep_data When true, nothing is removed ("keep data" in SPEC §14).
	 */
	public static function uninstall( bool $keep_data = false ): void {
		if ( $keep_data ) {
			return;
		}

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
	 * Deletes every option in OPTIONS on the current site.
	 */
	private static function delete_options(): void {
		foreach ( self::OPTIONS as $option ) {
			delete_option( $option );
		}
	}
}
