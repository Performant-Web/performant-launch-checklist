<?php
/**
 * The "What a visitor sees" section of the screen (SPEC §7 "Showing it", flow 9).
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist\Admin;

use Performant\LaunchChecklist\Environment;
use Performant\LaunchChecklist\Result;
use Performant\LaunchChecklist\VisitorCheck;
use Performant\LaunchChecklist\VisitorResult;

/**
 * Prints the stored last result, the page picker and the Check button. It reads one option and
 * sends nothing: the request happens only in VisitorCheckAction, when the owner presses Check.
 */
final class VisitorSection {

	private const FIELDS = 5;

	/**
	 * Print the section.
	 *
	 * @param Environment $env The environment.
	 */
	public function render( Environment $env ): void {
		$stored = ( new VisitorResult() )->load();
		$ids    = array_values( array_unique( array_merge( $stored['pages'], wp_list_pluck( $stored['results'], 'id' ) ) ) );
		$ids    = array_filter( $ids );
		if ( $ids ) {
			_prime_post_caches( $ids, false, false ); // One query for every title.
		}

		echo '<h2>' . esc_html__( 'What a visitor sees', 'performant-launch-checklist' ) . '</h2>';
		$this->print_message();

		if ( 0 === $stored['ran_at'] || ! $stored['results'] ) {
			echo '<p>' . esc_html__( 'Not checked yet. Pressing the button fetches this site\'s own pages, once, the way a visitor would.', 'performant-launch-checklist' ) . '</p>';
		} else {
			$format = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );
			/* translators: %s: date and time of the last run. */
			echo '<p>' . esc_html( sprintf( __( 'Last checked: %s', 'performant-launch-checklist' ), wp_date( $format, $stored['ran_at'] ) ) ) . '</p>';
			$errors = $this->errors( $stored );
			echo '<ul>';
			foreach ( $stored['results'] as $row ) {
				$this->print_line( $row, $env, $errors[ $row['id'] ] ?? '' );
			}
			echo '</ul>';
		}

		$this->print_check_form();
		$this->print_picker( $stored['pages'] );
	}

	/**
	 * WordPress's error messages from the last run, kept one minute by VisitorCheckAction. Read
	 * only when they can exist, so a quiet screen costs no query.
	 *
	 * @param array $stored The stored value.
	 * @phpstan-param array{pages: int[], ran_at: int, results: array<int, array{id: int, status: int, noindex: bool, mixed: bool}>} $stored
	 * @return array<int, string>
	 */
	private function errors( array $stored ): array {
		$failed = array_filter( $stored['results'], static fn( array $row ): bool => in_array( $row['status'], array( 0, VisitorCheck::TIMED_OUT, VisitorCheck::SSL_PROBLEM ), true ) );
		if ( ! $failed || time() - $stored['ran_at'] > 60 ) {
			return array();
		}
		$errors = get_transient( VisitorCheckAction::errors_key( get_current_user_id() ) );

		return is_array( $errors ) ? $errors : array();
	}

	/**
	 * One line: page link, state, cause.
	 *
	 * @param array       $row     A stored row.
	 * @param Environment $env     The environment.
	 * @param string      $message WordPress's error text, or empty.
	 * @phpstan-param array{id: int, status: int, noindex: bool, mixed: bool} $row
	 */
	private function print_line( array $row, Environment $env, string $message ): void {
		list( $state, $cause ) = $this->judge( $row, $env );
		if ( '' !== $message ) {
			$cause .= ' (' . $message . ')';
		}

		echo '<li>' . $this->page_link( $row['id'] ) . ': <strong>' . esc_html( $state ) . '</strong>. ' . esc_html( $cause ) . '</li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- page_link() escapes.
	}

	/**
	 * State and cause in words, from the stored status. Only stored answers are used.
	 *
	 * @param array       $row A stored row.
	 * @param Environment $env The environment.
	 * @return array{0: string, 1: string}
	 * @phpstan-param array{id: int, status: int, noindex: bool, mixed: bool} $row
	 */
	private function judge( array $row, Environment $env ): array {
		$status = $row['status'];
		$fix    = __( 'Fix', 'performant-launch-checklist' );
		$none   = __( 'Could not check', 'performant-launch-checklist' );

		$words = array(
			VisitorCheck::OTHER_ERROR   => array( $none, __( 'The site did not answer its own request', 'performant-launch-checklist' ) ),
			VisitorCheck::TIMED_OUT     => array( $none, __( 'Timed out after 10 seconds', 'performant-launch-checklist' ) ),
			VisitorCheck::SSL_PROBLEM   => array( $none, __( 'Certificate error', 'performant-launch-checklist' ) ),
			VisitorCheck::NOT_REQUESTED => array( __( 'Not checked', 'performant-launch-checklist' ), __( 'Not fetched: its address is not on this site', 'performant-launch-checklist' ) ),
			VisitorCheck::TIME_LIMIT    => array( __( 'Not checked', 'performant-launch-checklist' ), __( "Not checked: the server's time limit was near", 'performant-launch-checklist' ) ),
		);
		if ( isset( $words[ $status ] ) ) {
			return $words[ $status ];
		}
		if ( $status < 200 || $status > 299 ) {
			/* translators: %d: HTTP status code. */
			return array( $fix, sprintf( __( 'The page answered with status %d', 'performant-launch-checklist' ), $status ) );
		}
		if ( $row['mixed'] ) {
			return array( $fix, __( 'Loads http:// files on an https site', 'performant-launch-checklist' ) );
		}
		if ( ! $row['noindex'] ) {
			return array( __( 'Pass', 'performant-launch-checklist' ), __( 'Answered normally', 'performant-launch-checklist' ) );
		}
		if ( $env->expects( 'noindex' ) ) {
			return array( __( 'Expected', 'performant-launch-checklist' ), __( 'Asked not to be indexed, as expected on this kind of site', 'performant-launch-checklist' ) );
		}
		if ( '0' === (string) get_option( 'blog_public' ) ) {
			return array( $fix, __( "Asked not to be indexed: WordPress's setting (check 1)", 'performant-launch-checklist' ) );
		}

		return array( $fix, __( 'Asked not to be indexed: set by a theme or plugin', 'performant-launch-checklist' ) );
	}

	/**
	 * The page's title as a link; "Home page" for id 0.
	 *
	 * @param int $id Post id; 0 is the home page.
	 * @return string Escaped HTML.
	 */
	private function page_link( int $id ): string {
		$url   = 0 === $id ? home_url( '/' ) : get_permalink( $id );
		$title = 0 === $id ? __( 'Home page', 'performant-launch-checklist' ) : $this->title( $id );

		return '<a href="' . esc_url( (string) $url ) . '">' . esc_html( $title ) . '</a>';
	}

	/**
	 * A page's title; its id when the page is gone.
	 *
	 * @param int $id Post id.
	 */
	private function title( int $id ): string {
		$post  = get_post( $id );
		$title = $post ? get_the_title( $post ) : '';

		return '' !== $title ? $title : (string) $id;
	}

	/**
	 * The Check button: its own form, its own nonce.
	 */
	private function print_check_form(): void {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="' . esc_attr( VisitorCheckAction::RUN ) . '">';
		echo '<input type="hidden" name="_wpnonce" value="' . esc_attr( wp_create_nonce( VisitorCheckAction::RUN ) ) . '">';
		submit_button( __( 'Check what a visitor sees', 'performant-launch-checklist' ), 'primary', 'perflaunch-visitor-check', true, array( 'id' => 'perflaunch-visitor-check' ) );
		echo '</form>';
	}

	/**
	 * Five fields for the picked pages, one Save.
	 *
	 * @param int[] $pages Picked ids.
	 */
	private function print_picker( array $pages ): void {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="' . esc_attr( VisitorCheckAction::PAGES ) . '">';
		echo '<input type="hidden" name="_wpnonce" value="' . esc_attr( wp_create_nonce( VisitorCheckAction::PAGES ) ) . '">';
		for ( $i = 0; $i < self::FIELDS; $i++ ) {
			$id    = $pages[ $i ] ?? 0;
			$field = 'perflaunch-page-' . $i;
			echo '<p><label for="' . esc_attr( $field ) . '">' . esc_html__( 'Page address or ID', 'performant-launch-checklist' );
			echo '<span class="screen-reader-text"> ' . esc_html( (string) ( $i + 1 ) ) . '</span></label> ';
			echo '<input type="text" class="regular-text" id="' . esc_attr( $field ) . '" name="perflaunch_pages[]" value="' . ( $id ? esc_attr( (string) $id ) : '' ) . '">';
			if ( $id ) {
				echo ' <span>' . esc_html( $this->title( $id ) ) . '</span>';
			}
			echo '</p>';
		}
		submit_button( __( 'Save', 'performant-launch-checklist' ), 'secondary', 'submit', false );
		echo '</form>';
	}

	/**
	 * One line after the pick-pages post, when it refused or skipped something.
	 */
	private function print_message(): void {
		// Read only, to choose a line of text; nothing is stored.
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$code = isset( $_GET[ VisitorCheckAction::MESSAGE ] ) ? sanitize_key( wp_unslash( $_GET[ VisitorCheckAction::MESSAGE ] ) ) : '';
		if ( 'pages_too_many' === $code ) {
			$text = __( 'Five pages at most, so nothing was saved.', 'performant-launch-checklist' );
		} elseif ( 'pages_skipped' === $code ) {
			$text = __( 'Some entries were not published pages or posts on this site, so they were left out.', 'performant-launch-checklist' );
		} else {
			return;
		}
		// phpcs:enable
		echo '<div class="notice notice-warning inline"><p>' . esc_html( $text ) . '</p></div>';
	}
}
