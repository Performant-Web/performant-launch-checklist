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

		// Runs only on a post to admin-post.php by a logged-in user (SPEC §14).
		add_action(
			'admin_post_perflaunch_keep_data', // A literal, so the class loads only when the form is posted.
			static function (): void {
				( new Admin\KeepDataAction() )->handle();
			}
		);

		// "Ignore this one" and "Stop ignoring": admin-post.php only, logged in (SPEC §8 flow 3).
		add_action(
			'admin_post_perflaunch_ignore',
			static function (): void {
				( new Admin\IgnoreAction() )->ignore();
			}
		);
		add_action(
			'admin_post_perflaunch_unignore',
			static function (): void {
				( new Admin\IgnoreAction() )->unignore();
			}
		);

		// The visitor check and its page picks: admin-post.php only, logged in (SPEC §7, flow 9).
		add_action(
			'admin_post_perflaunch_visitor_check',
			static function (): void {
				( new Admin\VisitorCheckAction() )->run();
			}
		);
		add_action(
			'admin_post_perflaunch_visitor_pages',
			static function (): void {
				( new Admin\VisitorCheckAction() )->pages();
			}
		);

		// The Dashboard notice (SPEC §7): its hook is added only once the Dashboard loads.
		add_action(
			'load-index.php',
			static function (): void {
				( new Admin\DashboardNotice() )->register();
			}
		);
		add_action(
			'admin_post_perflaunch_dismiss_noindex_notice',
			static function (): void {
				( new Admin\DismissNoticeAction() )->handle();
			}
		);

		// Only under WP-CLI, so nothing loads on a page request (SPEC §6.4).
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			\WP_CLI::add_command( 'performant-launch', Cli::class );
		}

		/**
		 * Fires once the plugin has booted.
		 */
		do_action( 'perflaunch_loaded' );
	}
}
