<?php
/**
 * The "Dismiss for 30 days" form post of the Dashboard notice (SPEC §7).
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist\Admin;

/**
 * Stores when this user dismissed the notice on this site. A plain post to admin-post.php, so it
 * works without JavaScript; needs manage_options and a nonce. Plugin hooks it on
 * admin_post_perflaunch_dismiss_noindex_notice; there is no nopriv handler.
 */
final class DismissNoticeAction {

	/**
	 * Check the user and the nonce, store the time, go back to the Dashboard.
	 */
	public function handle(): void {
		$nonce = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';

		if ( ! current_user_can( 'manage_options' ) || ! wp_verify_nonce( $nonce, DashboardNotice::ACTION ) ) {
			wp_die(
				esc_html__( 'Sorry, you are not allowed to do that.', 'performant-launch-checklist' ),
				'',
				array( 'response' => 403 )
			);
		}

		$user_id = get_current_user_id();
		$stored  = get_user_meta( $user_id, DashboardNotice::META_KEY, true );
		$stored  = is_array( $stored ) ? $stored : array();

		$stored[ get_current_blog_id() ] = time();
		update_user_meta( $user_id, DashboardNotice::META_KEY, $stored );

		wp_safe_redirect( admin_url( 'index.php' ), 303 );
		exit;
	}
}
