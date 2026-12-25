<?php
/**
 * The "Ignore this one" and "Stop ignoring" form posts (SPEC F4, §8 flow 3).
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist\Admin;

use Performant\LaunchChecklist\Ignored;
use Performant\LaunchChecklist\Registry;

/**
 * Adds a check to this site's ignore list, or removes it. A plain form post to admin-post.php, so
 * it works without JavaScript. Needs manage_options and a nonce per check; only ids the Registry
 * knows are stored. Plugin hooks it on admin_post_perflaunch_ignore and admin_post_perflaunch_unignore;
 * there is no nopriv handler and no REST route.
 */
final class IgnoreAction {

	public const IGNORE = 'perflaunch_ignore';

	public const UNIGNORE = 'perflaunch_unignore';

	public const MESSAGE = 'perflaunch_msg';

	/**
	 * Handle "Ignore this one".
	 */
	public function ignore(): void {
		$this->handle( self::IGNORE );
	}

	/**
	 * Handle "Stop ignoring".
	 */
	public function unignore(): void {
		$this->handle( self::UNIGNORE );
	}

	/**
	 * The nonce action for one check and one button.
	 *
	 * @param string $action self::IGNORE or self::UNIGNORE.
	 * @param string $id     Check id.
	 */
	public static function nonce_action( string $action, string $id ): string {
		return $action . '_' . $id;
	}

	/**
	 * Check the user and the nonce, store, then go back to the screen.
	 *
	 * @param string $action self::IGNORE or self::UNIGNORE.
	 */
	private function handle( string $action ): void {
		// The nonce is verified below, against the posted id.
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$id    = isset( $_POST['check'] ) ? sanitize_key( wp_unslash( $_POST['check'] ) ) : '';
		$nonce = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';

		if ( ! current_user_can( 'manage_options' ) || ! wp_verify_nonce( $nonce, self::nonce_action( $action, $id ) ) ) {
			wp_die(
				esc_html__( 'Sorry, you are not allowed to do that.', 'performant-launch-checklist' ),
				'',
				array( 'response' => 403 )
			);
		}

		$screen = admin_url( 'tools.php?page=' . Screen::SLUG );
		$known  = ( new Registry() )->ids();
		if ( ! in_array( $id, $known, true ) ) {
			wp_safe_redirect( add_query_arg( self::MESSAGE, 'unknown', $screen ), 303 );
			exit;
		}

		$ignored = new Ignored();
		if ( self::IGNORE === $action ) {
			$ignored->add( $id, $known );
		} else {
			$ignored->remove( $id );
		}

		wp_safe_redirect( $screen, 303 );
		exit;
	}
}
