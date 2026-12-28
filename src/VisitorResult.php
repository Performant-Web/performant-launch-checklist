<?php
/**
 * The visitor check's stored last result (SPEC §7 "What is stored", §9).
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist;

/**
 * Keeps the picked page ids and the last result in one option that is not autoloaded, so the
 * screen reads it only when it is open. Only the fields SPEC §7 lists are written: anything
 * else passed in is dropped, and so is anything unreadable on the way out.
 */
final class VisitorResult {

	private const OPTION = 'perflaunch_visitor_check';

	private const MAX_PAGES   = 5;
	private const MAX_RESULTS = 6;

	/**
	 * The lowest status code: -4 is "not fetched, server time limit near". Codes -1 to -4 and 0
	 * are the checker's own answers; anything else is an HTTP status as received.
	 */
	private const MIN_STATUS = -4;
	private const MAX_STATUS = 599;

	/**
	 * The stored value, sanitized: pages, ran_at and results. Empty when nothing is stored or
	 * the stored value is unreadable.
	 *
	 * @return array{pages: int[], ran_at: int, results: array<int, array{id: int, status: int, noindex: bool, mixed: bool}>}
	 */
	public function load(): array {
		$stored = get_option( self::OPTION, array() );
		$stored = is_array( $stored ) ? $stored : array();

		return array(
			'pages'   => $this->clean_pages( $stored['pages'] ?? array() ),
			'ran_at'  => is_int( $stored['ran_at'] ?? null ) ? $stored['ran_at'] : 0,
			'results' => $this->clean_results( $stored['results'] ?? array() ),
		);
	}

	/**
	 * Stores the picked pages and keeps the last result.
	 *
	 * @param int[] $ids Post ids; 0 is the home page.
	 */
	public function save_pages( array $ids ): void {
		$stored = $this->load();

		$this->write( $this->clean_pages( $ids ), $stored['ran_at'], $stored['results'] );
	}

	/**
	 * Stores the last result and keeps the picked pages.
	 *
	 * @param int   $ran_at  Unix time the check ran.
	 * @param array $results One row per page: id, status, noindex, mixed.
	 * @phpstan-param array<int, array{id: int, status: int, noindex: bool, mixed: bool}> $results
	 */
	public function save_result( int $ran_at, array $results ): void {
		$stored = $this->load();

		$this->write( $stored['pages'], $ran_at, $this->clean_results( $results ) );
	}

	/**
	 * Writes the sanitized value, not autoloaded (SPEC §9: large or rarely read values stay off the autoload).
	 *
	 * @param int[] $pages   Picked pages.
	 * @param int   $ran_at  Unix time.
	 * @param array $results Rows.
	 * @phpstan-param array<int, array{id: int, status: int, noindex: bool, mixed: bool}> $results
	 */
	private function write( array $pages, int $ran_at, array $results ): void {
		update_option(
			self::OPTION,
			array(
				'pages'   => $pages,
				'ran_at'  => $ran_at,
				'results' => $results,
			),
			false
		);
	}

	/**
	 * Keeps up to five int ids, in the order given.
	 *
	 * @param mixed $pages Stored or passed-in value.
	 * @return int[]
	 */
	private function clean_pages( $pages ): array {
		if ( ! is_array( $pages ) ) {
			return array();
		}

		return array_slice( array_values( array_filter( $pages, 'is_int' ) ), 0, self::MAX_PAGES );
	}

	/**
	 * Keeps up to six rows with exactly the four listed fields, dropping any row whose id or
	 * status is not an int in range.
	 *
	 * @param mixed $results Stored or passed-in value.
	 * @return array<int, array{id: int, status: int, noindex: bool, mixed: bool}>
	 */
	private function clean_results( $results ): array {
		if ( ! is_array( $results ) ) {
			return array();
		}

		$rows = array();
		foreach ( $results as $row ) {
			if ( ! is_array( $row ) || ! is_int( $row['id'] ?? null ) || ! $this->is_status( $row['status'] ?? null ) ) {
				continue;
			}

			$rows[] = array(
				'id'      => $row['id'],
				'status'  => $row['status'],
				'noindex' => (bool) ( $row['noindex'] ?? false ),
				'mixed'   => (bool) ( $row['mixed'] ?? false ),
			);

			if ( count( $rows ) === self::MAX_RESULTS ) {
				break;
			}
		}

		return $rows;
	}

	/**
	 * Whether a value is a status the checker can store.
	 *
	 * @param mixed $status Value to test.
	 */
	private function is_status( $status ): bool {
		return is_int( $status ) && $status >= self::MIN_STATUS && $status <= self::MAX_STATUS;
	}
}
