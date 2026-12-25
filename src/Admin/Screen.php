<?php
/**
 * Tools → Launch Checklist (SPEC §9, Admin UI).
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist\Admin;

use Performant\LaunchChecklist\Diagnostics;
use Performant\LaunchChecklist\Environment;
use Performant\LaunchChecklist\Ignored;
use Performant\LaunchChecklist\Registry;
use Performant\LaunchChecklist\Result;
use Performant\LaunchChecklist\Summary;

/**
 * Server-rendered, read only. The checks run only when this screen is rendered (SPEC §7).
 */
final class Screen {

	public const SLUG = 'performant-launch-checklist';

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
		$summary = new Summary();
		$labels  = array();
		foreach ( ( new Registry() )->checks() as $check ) {
			$labels[ $check->id() ] = $check->label();
		}

		echo '<div class="wrap"><h1>' . esc_html__( 'Launch Checklist', 'performant-launch-checklist' ) . '</h1>';
		echo '<h2>' . esc_html( $summary->headline( $results ) ) . '</h2>';
		if ( '' !== $summary->note( $results ) ) {
			echo '<p>' . esc_html( $summary->note( $results ) ) . '</p>';
		}
		echo '<p>' . esc_html( $this->environment_line( $env ) ) . '</p>';

		echo '<table class="widefat striped"><thead><tr>';
		foreach ( array( __( 'Check', 'performant-launch-checklist' ), __( 'State', 'performant-launch-checklist' ), __( 'What we found', 'performant-launch-checklist' ), __( 'Next step', 'performant-launch-checklist' ) ) as $heading ) {
			echo '<th scope="col">' . esc_html( $heading ) . '</th>';
		}
		echo '</tr></thead><tbody>';
		foreach ( $summary->sorted( $results ) as $id => $result ) {
			$this->print_row( $id, $labels[ $id ] ?? $id, $result );
		}
		echo '</tbody></table>';
		$this->print_diagnostics( $env, $results );
		echo '</div>';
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
	 * One table row.
	 *
	 * @param string $id     Check id.
	 * @param string $label  Check name.
	 * @param Result $result The result.
	 */
	private function print_row( string $id, string $label, Result $result ): void {
		$learn = '' !== $result->learn_more() ? $result->learn_more() : Result::guide_url( $id );

		echo '<tr><td>' . esc_html( $label ) . '</td>';
		echo '<td>' . esc_html( $this->state_label( $result->state() ) ) . '</td>';
		echo '<td>' . esc_html( $result->cause() ) . '</td><td>';
		if ( '' !== $result->link() ) {
			echo '<a href="' . esc_url( $result->link() ) . '">' . esc_html( $result->link_label() ) . '</a> ';
		}
		echo '<a href="' . esc_url( $learn ) . '" target="_blank" rel="noopener">' . esc_html__( 'Learn more', 'performant-launch-checklist' ) . '</a>';
		echo '</td></tr>';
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
