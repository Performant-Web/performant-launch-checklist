<?php
/**
 * Covers SPEC §7 "What is stored" and flow 9: the visitor check's last result (SPEC §9 VisitorResult).
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist\Tests;

use Performant\LaunchChecklist\VisitorResult;
use WP_UnitTestCase;

/**
 * Covers VisitorResult.
 */
class VisitorResultTest extends WP_UnitTestCase {

	private const OPTION = 'perflaunch_visitor_check';

	public function set_up() {
		parent::set_up();
		delete_option( self::OPTION );
	}

	/**
	 * One result row, with the four listed fields.
	 *
	 * @param array $extra Fields to override or add.
	 */
	private function row( array $extra = array() ): array {
		return array_merge(
			array(
				'id'      => 0,
				'status'  => 200,
				'noindex' => false,
				'mixed'   => false,
			),
			$extra
		);
	}

	/**
	 * The shape of an empty store.
	 */
	private function empty_store(): array {
		return array(
			'pages'   => array(),
			'ran_at'  => 0,
			'results' => array(),
		);
	}

	public function test_empty_when_nothing_stored() {
		$this->assertSame( $this->empty_store(), ( new VisitorResult() )->load() );
	}

	public function test_round_trips_pages_and_a_result() {
		$store = new VisitorResult();
		$store->save_pages( array( 0, 7 ) );
		$store->save_result(
			1798761600,
			array(
				$this->row(),
				$this->row(
					array(
						'id'      => 7,
						'status'  => 404,
						'noindex' => true,
					)
				),
			)
		);

		$stored = $store->load();

		$this->assertSame( array( 0, 7 ), $stored['pages'] );
		$this->assertSame( 1798761600, $stored['ran_at'] );
		$this->assertSame(
			array(
				$this->row(),
				$this->row(
					array(
						'id'      => 7,
						'status'  => 404,
						'noindex' => true,
					)
				),
			),
			$stored['results']
		);
	}

	public function test_saving_pages_keeps_the_last_result_and_saving_a_result_keeps_the_pages() {
		$store = new VisitorResult();
		$store->save_result( 100, array( $this->row() ) );
		$store->save_pages( array( 3 ) );

		$stored = $store->load();
		$this->assertSame( array( 3 ), $stored['pages'] );
		$this->assertSame( 100, $stored['ran_at'] );
		$this->assertSame( array( $this->row() ), $stored['results'] );

		$store->save_result(
			200,
			array(
				$this->row(
					array(
						'id'     => 3,
						'status' => 500,
						'mixed'  => true,
					)
				),
			)
		);

		$stored = $store->load();
		$this->assertSame( array( 3 ), $stored['pages'] );
		$this->assertSame( 200, $stored['ran_at'] );
	}

	public function test_extra_keys_passed_in_are_not_stored() {
		$store = new VisitorResult();
		$store->save_result(
			100,
			array(
				$this->row(
					array(
						'body'    => '<html>',
						'headers' => array( 'a' => 'b' ),
						'url'     => 'https://example.org/',
					)
				),
			)
		);

		$stored = get_option( self::OPTION );
		$this->assertSame( array( 'id', 'status', 'noindex', 'mixed' ), array_keys( $stored['results'][0] ) );
		$this->assertSame( array( 'pages', 'ran_at', 'results' ), array_keys( $stored ) );
		$this->assertArrayNotHasKey( 'body', $stored['results'][0] );
		$this->assertArrayNotHasKey( 'url', $stored['results'][0] );
	}

	public function test_extra_keys_already_stored_are_dropped_on_read() {
		update_option(
			self::OPTION,
			array(
				'pages'   => array( 0 ),
				'ran_at'  => 100,
				'results' => array(
					$this->row(
						array(
							'body' => 'x',
							'url'  => 'https://example.org/',
						)
					),
				),
				'extra'   => 'nope',
			),
			false
		);

		$stored = ( new VisitorResult() )->load();

		$this->assertSame( array( 'pages', 'ran_at', 'results' ), array_keys( $stored ) );
		$this->assertSame( array( 'id', 'status', 'noindex', 'mixed' ), array_keys( $stored['results'][0] ) );
	}

	public function test_option_is_not_autoloaded_after_first_write() {
		global $wpdb;

		$store = new VisitorResult();
		$store->save_pages( array( 0 ) );
		$store->save_result( 100, array( $this->row() ) );

		// Read the autoload column itself: get_option() would not show it.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$autoload = $wpdb->get_var( $wpdb->prepare( "SELECT autoload FROM {$wpdb->options} WHERE option_name = %s", self::OPTION ) );

		$this->assertContains( $autoload, array( 'no', 'off', 'auto-off' ) );
	}

	public function test_corrupt_value_reads_as_empty() {
		update_option( self::OPTION, 'not-an-array', false );
		$this->assertSame( $this->empty_store(), ( new VisitorResult() )->load() );

		update_option(
			self::OPTION,
			array(
				'pages'   => 'x',
				'ran_at'  => 'soon',
				'results' => array(
					'row',
					array(
						'id'      => 'a',
						'status'  => 200,
						'noindex' => false,
						'mixed'   => false,
					),
				),
			),
			false
		);

		$this->assertSame( $this->empty_store(), ( new VisitorResult() )->load() );
	}

	public function test_non_int_ids_and_statuses_are_dropped_and_lists_are_capped() {
		$store = new VisitorResult();
		$store->save_pages( array( 1, 2, 3, 4, 5, 6, 7 ) );
		$this->assertCount( 5, $store->load()['pages'] );

		$rows = array();
		for ( $i = 1; $i <= 8; $i++ ) {
			$rows[] = $this->row( array( 'id' => $i ) );
		}
		$rows[] = $this->row( array( 'id' => 'x' ) );
		$rows[] = $this->row( array( 'status' => '200' ) );
		$store->save_result( 100, $rows );

		$stored = $store->load();
		$this->assertCount( 6, $stored['results'] );
		$this->assertSame( array( 1, 2, 3, 4, 5, 6 ), array_column( $stored['results'], 'id' ) );
	}
}
