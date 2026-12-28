<?php
/**
 * The visitor check: fetches the site's own pages, logged out (SPEC §7 "Visitor check", §6.2).
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist;

/**
 * The one place that makes a request, and only to addresses under home_url(). Only
 * Admin\VisitorCheckAction calls it, when the owner presses the Check button.
 */
final class VisitorCheck {

	public const NOT_REQUESTED = -1;
	public const TIMED_OUT     = -2;
	public const SSL_PROBLEM   = -3;
	public const TIME_LIMIT    = -4;
	public const OTHER_ERROR   = 0;

	private const MAX_REQUESTS = 6;
	private const TIMEOUT      = 10;

	/**
	 * Seconds one more request may need, plus what the run still has to store.
	 */
	private const TIME_MARGIN = 12;

	/**
	 * Fetch the home page, then each picked page, one after another.
	 *
	 * @param int[]       $ids Picked post ids; 0 is the home page and is always checked first.
	 * @param Environment $env The environment.
	 * @return array<int, array{id: int, status: int, noindex: bool, mixed: bool, result: Result, message: string}>
	 *         One row per page. "message" is the WordPress error text, for showing once; never store it.
	 */
	public function run( array $ids, Environment $env ): array {
		$rows    = array();
		$stopped = false;
		$https   = str_starts_with( home_url(), 'https://' );
		$wanted  = array_slice( array_values( array_unique( array_merge( array( 0 ), array_filter( $ids, 'is_int' ) ) ) ), 0, self::MAX_REQUESTS );

		foreach ( $wanted as $id ) {
			$stopped = $stopped || $this->near_time_limit();
			$rows[]  = $stopped
				? $this->row( $id, self::TIME_LIMIT, null, '', $env )
				: $this->check_page( $id, $https, $env );
		}

		return $rows;
	}

	/**
	 * Fetch one page and read it.
	 *
	 * @param int         $id    Post id; 0 is the home page.
	 * @param bool        $https Whether the home address is https.
	 * @param Environment $env   The environment.
	 * @return array{id: int, status: int, noindex: bool, mixed: bool, result: Result, message: string}
	 */
	private function check_page( int $id, bool $https, Environment $env ): array {
		$url = 0 === $id ? home_url( '/' ) : get_permalink( $id );
		if ( ! is_string( $url ) || ! $this->is_own_address( $url ) ) {
			return $this->row( $id, self::NOT_REQUESTED, null, '', $env );
		}

		$answer = wp_remote_get(
			$url,
			array(
				'timeout' => self::TIMEOUT,
				'cookies' => array(),
				'headers' => array(),
			)
		);

		if ( is_wp_error( $answer ) ) {
			$message = $answer->get_error_message();
			return $this->row( $id, $this->error_status( $message ), null, $message, $env );
		}

		$page = VisitorPage::read(
			(int) wp_remote_retrieve_response_code( $answer ),
			wp_remote_retrieve_headers( $answer ),
			(string) wp_remote_retrieve_body( $answer ),
			$https
		);

		return $this->row( $id, $page->status(), $page, '', $env );
	}

	/**
	 * Whether an address is under home_url(): the only addresses ever requested.
	 *
	 * @param string $url Address.
	 */
	private function is_own_address( string $url ): bool {
		return str_starts_with( $url, trailingslashit( home_url() ) );
	}

	/**
	 * Whether another request could pass the server's time limit (SPEC §15.10). Never raises it.
	 */
	private function near_time_limit(): bool {
		$limit = (int) ini_get( 'max_execution_time' );
		if ( $limit <= 0 ) {
			return false;
		}
		$started = (float) ( $_SERVER['REQUEST_TIME_FLOAT'] ?? microtime( true ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		return ( microtime( true ) - $started ) + self::TIME_MARGIN > $limit;
	}

	/**
	 * The status for a failed request.
	 *
	 * @param string $message WordPress's error message.
	 */
	private function error_status( string $message ): int {
		$text = strtolower( $message );
		if ( str_contains( $text, 'timed out' ) || str_contains( $text, 'curl error 28' ) ) {
			return self::TIMED_OUT;
		}
		if ( str_contains( $text, 'ssl' ) || str_contains( $text, 'certificate' ) ) {
			return self::SSL_PROBLEM;
		}
		return self::OTHER_ERROR;
	}

	/**
	 * One page's line.
	 *
	 * @param int              $id      Post id.
	 * @param int              $status  Status code or one of the constants.
	 * @param VisitorPage|null $page    What was read, when something was fetched.
	 * @param string           $message WordPress error text.
	 * @param Environment      $env     The environment.
	 * @return array{id: int, status: int, noindex: bool, mixed: bool, result: Result, message: string}
	 */
	private function row( int $id, int $status, ?VisitorPage $page, string $message, Environment $env ): array {
		return array(
			'id'      => $id,
			'status'  => $status,
			'noindex' => null !== $page && $page->noindex(),
			'mixed'   => null !== $page && $page->mixed(),
			'result'  => null === $page ? Result::not_checked( __( 'Could not check this page.', 'performant-launch-checklist' ) ) : $this->judge( $page, $env ),
			'message' => $message,
		);
	}

	/**
	 * Pass, fix or expected for a page that was fetched.
	 *
	 * @param VisitorPage $page What was read.
	 * @param Environment $env  The environment.
	 */
	private function judge( VisitorPage $page, Environment $env ): Result {
		if ( ! $page->status_ok() ) {
			/* translators: %d: HTTP status code. */
			return Result::fix( sprintf( __( 'The page answered with status %d to a visitor.', 'performant-launch-checklist' ), $page->status() ) );
		}

		if ( $page->mixed() ) {
			return Result::fix( __( 'This https page loads something from an http:// address.', 'performant-launch-checklist' ) );
		}

		if ( ! $page->noindex() ) {
			return Result::pass();
		}

		if ( $env->expects( 'noindex' ) ) {
			return Result::expected( __( 'The page asks search engines not to index it, as expected on this kind of site.', 'performant-launch-checklist' ) );
		}

		if ( '0' === (string) get_option( 'blog_public' ) ) {
			return Result::fix(
				__( "The page asks search engines not to index it. This is WordPress's setting (check 1).", 'performant-launch-checklist' ),
				admin_url( 'options-reading.php' ),
				__( 'Settings → Reading', 'performant-launch-checklist' )
			);
		}

		return Result::fix( __( "The page asks search engines not to index it. This is set by a theme or plugin, not by WordPress's setting.", 'performant-launch-checklist' ) );
	}
}
