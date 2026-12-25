<?php
/**
 * The "keep data" form post (SPEC §14).
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist\Admin;

/**
 * Stores or clears this site's choice to keep the ignore list when the plugin is deleted. A plain
 * form post to admin-post.php, so it works without JavaScript. Ticked stores '1', not autoloaded;
 * unticked deletes the option, so the default (delete everything on uninstall) leaves no row.
 * Plugin hooks it on admin_post_perflaunch_keep_data; there is no nopriv handler.
 */
final class KeepDataAction {

	public const ACTION = 'perflaunch_keep_data';

	public const OPTION = 'perflaunch_keep_data';

	/**
	 * Check the user and the nonce, store or delete, then go back to the screen.
	 */
	public function handle(): void {
		$nonce = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';
		if ( ! current_user_can( 'manage_options' ) || ! wp_verify_nonce( $nonce, self::ACTION ) ) {
			wp_die(
				esc_html__( 'Sorry, you are not allowed to do that.', 'performant-launch-checklist' ),
				'',
				array( 'response' => 403 )
			);
		}

		// The nonce was verified above.
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$keep = isset( $_POST[ self::OPTION ] ) && '1' === sanitize_text_field( wp_unslash( $_POST[ self::OPTION ] ) );
		if ( $keep ) {
			update_option( self::OPTION, '1', false );
		} else {
			delete_option( self::OPTION );
		}

		wp_safe_redirect( admin_url( 'tools.php?page=' . Screen::SLUG ), 303 );
		exit;
	}
}
