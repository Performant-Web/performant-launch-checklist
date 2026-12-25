<?php
/**
 * Plugin entry point.
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist;

/**
 * Wires the components together on plugins_loaded. Components are added as they're built (SPEC §9, ROADMAP).
 */
final class Plugin {

	/**
	 * Whether boot() has run.
	 *
	 * @var bool
	 */
	private static bool $booted = false;

	/**
	 * Hook everything up, once.
	 */
	public static function boot(): void {
		if ( self::$booted ) {
			return;
		}
		self::$booted = true;

		// The screen only: nothing on the front end (SPEC §6.4).
		add_action(
			'admin_menu',
			static function (): void {
				( new Admin\Screen() )->register();
			}
		);

		/**
		 * Fires once the plugin has booted.
		 */
		do_action( 'perflaunch_loaded' );
	}
}
