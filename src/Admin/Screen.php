<?php
/**
 * Tools → Launch Checklist (SPEC §9, Admin UI).
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist\Admin;

use Performant\LaunchChecklist\Check;
use Performant\LaunchChecklist\Diagnostics;
use Performant\LaunchChecklist\Environment;
use Performant\LaunchChecklist\Ignored;
use Performant\LaunchChecklist\Registry;
use Performant\LaunchChecklist\Result;
use Performant\LaunchChecklist\Summary;
use Performant\LaunchChecklist\VisitorResult;

/**
 * Server-rendered, read only. The checks run only when this screen is rendered (SPEC §7).
 */
final class Screen {

	public const SLUG = 'performant-launch-checklist';

	// Links in the Next step cell get a 24px-high target with room between them (WCAG 2.2 target size).
	private const LINK_STYLE = 'display:inline-block;padding:5px 0;margin-right:12px';

	private const SUPPORT_URL = 'https://wordpress.org/support/plugin/performant-launch-checklist/';

	/**
	 * Hook the menu. Called on admin_menu only, so nothing runs on the front end.
	 */
	public function register(): void {
		if ( is_network_admin() ) {
			return;
		}
		add_management_page(
			__( 'Launch Checklist', 'performant-launch-checklist' ),
			__( 'Launch Checklist', 'performant-launch-checklist' ),
			'manage_options',
			self::SLUG,
			array( $this, 'render' )
		);
	}

	/**
	 * Run the checks and print the page.
	 */
	public function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to access this page.', 'performant-launch-checklist' ), 403 );
		}

		// All three options are not autoloaded: one query reads them together (SPEC §10 screen budget).
		wp_prime_option_caches( array( 'perflaunch_ignored', KeepDataAction::OPTION, VisitorResult::OPTION ) );

		$env     = Environment::from_wordpress();
		$results = ( new Registry() )->run( $env, new Ignored() );

		$this->print_page( $env, $results );
	}

	/**
	 * Print the page for these results.
	 *
	 * @param Environment           $env     The environment.
	 * @param array<string, Result> $results Results by id, in Registry order.
	 */
	public function print_page( Environment $env, array $results ): void {
		$summary  = new Summary();
		$ignored  = ( new Ignored() )->all();
		$labels   = array();
		$built_in = array();
		foreach ( ( new Registry() )->checks() as $check ) {
			$labels[ $check->id() ]   = $check->label();
			$built_in[ $check->id() ] = self::is_built_in( $check );
		}

		echo '<div class="wrap"><h1>' . esc_html__( 'Launch Checklist', 'performant-launch-checklist' ) . '</h1>';
		echo '<h2>' . esc_html( $summary->headline( $results ) ) . '</h2>';
		if ( '' !== $summary->note( $results ) ) {
			echo '<p>' . esc_html( $summary->note( $results ) ) . '</p>';
		}
		echo '<p>' . esc_html( $this->environment_line( $env ) ) . '</p>';
		$this->print_message();

		echo '<table class="widefat striped"><thead><tr>';
		foreach ( array( __( 'Check', 'performant-launch-checklist' ), __( 'State', 'performant-launch-checklist' ), __( 'What we found', 'performant-launch-checklist' ), __( 'Next step', 'performant-launch-checklist' ) ) as $heading ) {
			echo '<th scope="col">' . esc_html( $heading ) . '</th>';
		}
		echo '</tr></thead><tbody>';
		foreach ( $summary->sorted( $results ) as $id => $result ) {
			$this->print_row( $id, $labels[ $id ] ?? $id, $result, in_array( $id, $ignored, true ), $built_in[ $id ] ?? false );
		}
		echo '</tbody></table>';
		( new VisitorSection() )->render( $env );
		$this->print_keep_data();
		$this->print_diagnostics( $env, $results );
		echo '</div>';
	}

	/**
	 * The "keep data" checkbox: a plain form post to admin-post.php, so it works without script.
	 * Unticked by default, so deleting the plugin removes everything (SPEC §14).
	 */
	private function print_keep_data(): void {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="' . esc_attr( KeepDataAction::ACTION ) . '">';
		wp_nonce_field( KeepDataAction::ACTION );
		echo '<p><label><input type="checkbox" name="' . esc_attr( KeepDataAction::OPTION ) . '" value="1"' . checked( '1', get_option( KeepDataAction::OPTION ), false ) . '> ';
		echo esc_html__( 'Keep the ignore list when this plugin is deleted', 'performant-launch-checklist' ) . '</label> ';
		submit_button( __( 'Save', 'performant-launch-checklist' ), 'secondary', 'submit', false );
		echo '</p></form>';
	}

	/**
	 * The Copy diagnostics block and the support link. A textarea to select all: no script.
	 *
	 * @param Environment           $env     The environment.
	 * @param array<string, Result> $results Results by id, in Registry order.
	 */
	private function print_diagnostics( Environment $env, array $results ): void {
		echo '<h2>' . esc_html__( 'Copy diagnostics', 'performant-launch-checklist' ) . '</h2>';
		echo '<p><label for="perflaunch-diagnostics">' . esc_html__( 'Paste this into a support request so we can see your setup. It holds no email address and no full web address.', 'performant-launch-checklist' ) . '</label></p>';
		echo '<p><textarea id="perflaunch-diagnostics" readonly class="large-text code" rows="14">' . esc_textarea( ( new Diagnostics() )->build( $env, $results ) ) . '</textarea></p>';
		echo '<p><a href="' . esc_url( self::SUPPORT_URL ) . '" target="_blank" rel="noopener">' . esc_html__( 'Ask on the support forum', 'performant-launch-checklist' ) . '</a></p>';
	}

	/**
	 * The environment sentence.
	 *
	 * @param Environment $env The environment.
	 */
	private function environment_line( Environment $env ): string {
		if ( ! $env->is_set() ) {
			return __( 'No environment type is set, so this counts as production. Set WP_ENVIRONMENT_TYPE in wp-config.php to mark a staging site.', 'performant-launch-checklist' );
		}

		/* translators: %s: environment type, for example production. */
		return sprintf( __( 'WordPress reports this site as: %s.', 'performant-launch-checklist' ), $env->type() );
	}

	/**
	 * Only the built-in checks have a guide, so only their rows get Learn more (SPEC §15.8).
	 *
	 * @param Check $check The check.
	 */
	private static function is_built_in( Check $check ): bool {
		return str_starts_with( get_class( $check ), 'Performant\\LaunchChecklist\\Checks\\' );
	}

	/**
	 * A fix link is printed only when it is on this site's admin, whichever check gave it (SPEC §15.8).
	 *
	 * @param string $link The link the result gives, or empty.
	 */
	private function local_link( string $link ): string {
		return '' !== $link && str_starts_with( $link, admin_url() ) ? $link : '';
	}

	/**
	 * One table row.
	 *
	 * @param string $id       Check id.
	 * @param string $label    Check name.
	 * @param Result $result   The result.
	 * @param bool   $ignored  Whether the id is on the ignore list.
	 * @param bool   $built_in Whether the check is one of ours, so it has a guide.
	 */
	private function print_row( string $id, string $label, Result $result, bool $ignored, bool $built_in ): void {
		$link = $this->local_link( $result->link() );

		echo '<tr><td>' . esc_html( $label ) . '</td>';
		echo '<td>' . esc_html( $this->state_label( $result->state() ) ) . '</td>';
		echo '<td>' . esc_html( $result->cause() ) . '</td><td>';
		if ( '' !== $link ) {
			echo '<a href="' . esc_url( $link ) . '" style="' . esc_attr( self::LINK_STYLE ) . '">' . esc_html( $result->link_label() ) . '</a> ';
		}
		if ( $built_in ) {
			$learn = '' !== $result->learn_more() ? $result->learn_more() : Result::guide_url( $id );
			echo '<a href="' . esc_url( $learn ) . '" target="_blank" rel="noopener" style="' . esc_attr( self::LINK_STYLE ) . '">' . esc_html__( 'Learn more', 'performant-launch-checklist' ) . '</a>';
		}
		$this->print_ignore_button( $id, $result->state(), $ignored );
		echo '</td></tr>';
	}

	/**
	 * "Ignore this one" on a fix, expected or "Could not check" row; "Stop ignoring" on an ignored
	 * one. A passing or not-checked row has nothing to ignore. A plain form post: no script.
	 *
	 * @param string $id      Check id.
	 * @param string $state   The row's state.
	 * @param bool   $ignored Whether the id is on the ignore list. The Registry leaves a "Could not
	 *                        check" row as it is even when ignored, so it still needs "Stop ignoring".
	 */
	private function print_ignore_button( string $id, string $state, bool $ignored ): void {
		if ( Result::IGNORED === $state || ( $ignored && Result::ERROR === $state ) ) {
			$action = IgnoreAction::UNIGNORE;
			$label  = __( 'Stop ignoring', 'performant-launch-checklist' );
		} elseif ( in_array( $state, array( Result::FIX, Result::EXPECTED, Result::ERROR ), true ) ) {
			$action = IgnoreAction::IGNORE;
			$label  = __( 'Ignore this one', 'performant-launch-checklist' );
		} else {
			return;
		}

		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="' . esc_attr( $action ) . '">';
		echo '<input type="hidden" name="check" value="' . esc_attr( $id ) . '">';
		wp_nonce_field( IgnoreAction::nonce_action( $action, $id ), '_wpnonce', false );
		submit_button( $label, 'secondary small', 'submit', false, array( 'id' => 'perflaunch-' . $action . '-' . $id ) );
		echo '</form>';
	}

	/**
	 * One line after a post that was refused because the check id is unknown.
	 */
	private function print_message(): void {
		// Read only, to choose a line of text; nothing is stored.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET[ IgnoreAction::MESSAGE ] ) && 'unknown' === sanitize_key( wp_unslash( $_GET[ IgnoreAction::MESSAGE ] ) ) ) {
			echo '<div class="notice notice-error inline"><p>' . esc_html__( 'That check is not one we know, so nothing was changed.', 'performant-launch-checklist' ) . '</p></div>';
		}
	}

	/**
	 * The word for a state; never colour only.
	 *
	 * @param string $state A Result state.
	 */
	private function state_label( string $state ): string {
		$labels = array(
			Result::FIX         => __( 'Fix', 'performant-launch-checklist' ),
			Result::PASS        => __( 'Pass', 'performant-launch-checklist' ),
			Result::EXPECTED    => __( 'Expected', 'performant-launch-checklist' ),
			Result::IGNORED     => __( 'Ignored', 'performant-launch-checklist' ),
			Result::NOT_CHECKED => __( 'Not checked', 'performant-launch-checklist' ),
			Result::ERROR       => __( 'Could not check', 'performant-launch-checklist' ),
		);

		return $labels[ $state ] ?? $state;
	}
}
