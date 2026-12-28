<?php
/**
 * The visitor check's two form posts (SPEC §7 "Visitor check", flow 9).
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist\Admin;

use Performant\LaunchChecklist\Environment;
use Performant\LaunchChecklist\VisitorCheck;
use Performant\LaunchChecklist\VisitorResult;

/**
 * "Check what a visitor sees" (run) and "pick pages" (save). Plain posts to admin-post.php, each
 * with its own nonce and manage_options; no nopriv handler, and nothing reaches it from the CLI
 * or a schedule. Plugin hooks them on admin_post_perflaunch_visitor_check and
 * admin_post_perflaunch_visitor_pages.
 */
final class VisitorCheckAction {

	public const RUN   = 'perflaunch_visitor_check';
	public const PAGES = 'perflaunch_visitor_pages';

	public const MESSAGE = 'perflaunch_msg';

	private const MAX_PICKS = 5;

	private const ERRORS_FOR = 60;

	/**
	 * The transient that carries WordPress's error messages to the screen, once.
	 *
	 * @param int $user_id User id.
	 */
	public static function errors_key( int $user_id ): string {
		return 'perflaunch_visitor_errors_' . $user_id;
	}

	/**
	 * Run the check on the home page and the picked pages, store the result, go back.
	 */
	public function run(): void {
		$this->authorize( self::RUN );

		$result = new VisitorResult();
		$rows   = ( new VisitorCheck() )->run( $result->load()['pages'], Environment::from_wordpress() );

		$errors = array();
		foreach ( $rows as $row ) {
			if ( '' !== $row['message'] ) {
				$errors[ $row['id'] ] = $row['message'];
			}
		}
		if ( $errors ) {
			set_transient( self::errors_key( get_current_user_id() ), $errors, self::ERRORS_FOR );
		}

		$result->save_result( time(), $rows );
		$this->back();
	}

	/**
	 * Save the picked pages, or say why not.
	 */
	public function pages(): void {
		$this->authorize( self::PAGES );

		// The nonce was verified above; each value is cleaned below.
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$posted = isset( $_POST['perflaunch_pages'] ) && is_array( $_POST['perflaunch_pages'] ) ? wp_unslash( $_POST['perflaunch_pages'] ) : array();
		$values = array_filter(
			array_map( static fn( $value ): string => is_scalar( $value ) ? trim( sanitize_text_field( (string) $value ) ) : '', $posted ),
			static fn( string $value ): bool => '' !== $value
		);

		if ( count( $values ) > self::MAX_PICKS ) {
			$this->back( array( self::MESSAGE => 'pages_too_many' ) );
		}

		$ids     = array();
		$skipped = 0;
		$front   = (int) get_option( 'page_on_front' );
		foreach ( $values as $value ) {
			$id = $this->resolve( $value );
			if ( ! $this->is_pickable( $id ) ) {
				++$skipped;
			} elseif ( $id !== $front && ! in_array( $id, $ids, true ) ) {
				$ids[] = $id;
			}
		}

		( new VisitorResult() )->save_pages( $ids );

		$this->back( $skipped > 0 ? array( self::MESSAGE => 'pages_skipped', 'skipped' => $skipped ) : array() ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing
	}

	/**
	 * A post id from an id or an address on this site; 0 when it is neither.
	 *
	 * @param string $value What the owner typed.
	 */
	private function resolve( string $value ): int {
		if ( ctype_digit( $value ) ) {
			return (int) $value;
		}
		return str_starts_with( $value, trailingslashit( home_url() ) ) ? url_to_postid( $value ) : 0;
	}

	/**
	 * Whether the id is a published post or page.
	 *
	 * @param int $id Post id.
	 */
	private function is_pickable( int $id ): bool {
		$post = $id > 0 ? get_post( $id ) : null;
		return $post && 'publish' === $post->post_status && in_array( $post->post_type, array( 'post', 'page' ), true );
	}

	/**
	 * Refuse with 403 unless this user may and the nonce is this action's.
	 *
	 * @param string $action Nonce action.
	 */
	private function authorize( string $action ): void {
		$nonce = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( ! current_user_can( 'manage_options' ) || ! wp_verify_nonce( $nonce, $action ) ) {
			wp_die(
				esc_html__( 'Sorry, you are not allowed to do that.', 'performant-launch-checklist' ),
				'',
				array( 'response' => 403 )
			);
		}
	}

	/**
	 * Go back to the screen.
	 *
	 * @param array<string, string|int> $args Query arguments to add.
	 */
	private function back( array $args = array() ): void {
		wp_safe_redirect( add_query_arg( $args, admin_url( 'tools.php?page=' . Screen::SLUG ) ), 303 );
		exit;
	}
}
