<?php
/**
 * Covers SPEC §7 "Visitor check", flow 9.
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist\Tests;

use Performant\LaunchChecklist\Environment;
use Performant\LaunchChecklist\Result;
use Performant\LaunchChecklist\VisitorCheck;
use WP_Error;
use WP_UnitTestCase;

/**
 * VisitorCheck with pre_http_request answering.
 */
class VisitorCheckTest extends WP_UnitTestCase {

	/**
	 * Requests seen.
	 *
	 * @var array
	 */
	private array $requests = array();

	/**
	 * Answer to give: array response, or a callable( $url ) returning one or a WP_Error.
	 *
	 * @var mixed
	 */
	private $answer;

	/**
	 * Saved time limit.
	 *
	 * @var mixed
	 */
	private $old_limit;

	/**
	 * Saved request start.
	 *
	 * @var mixed
	 */
	private $old_start;

	public function set_up() {
		parent::set_up();
		$this->requests  = array();
		$this->answer    = $this->page();
		$this->old_limit = ini_get( 'max_execution_time' );
		$this->old_start = microtime( true );
		add_filter( 'pre_http_request', array( $this, 'intercept' ), 10, 3 );
	}

	public function tear_down() {
		ini_set( 'max_execution_time', (string) $this->old_limit ); // phpcs:ignore WordPress.PHP.IniSet
		$_SERVER['REQUEST_TIME_FLOAT'] = $this->old_start; // phpcs:ignore
		parent::tear_down();
	}

	public function intercept( $pre, $args, $url ) {
		$this->requests[] = array( $url, $args );
		return is_callable( $this->answer ) ? ( $this->answer )( $url ) : $this->answer;
	}

	private function page( string $body = '<p>Hi</p>', int $status = 200, array $headers = array() ): array {
		return array(
			'headers'  => $headers,
			'body'     => $body,
			'response' => array(
				'code'    => $status,
				'message' => '',
			),
			'cookies'  => array(),
		);
	}

	private function run_check( array $ids = array(), string $type = 'production' ): array {
		return ( new VisitorCheck() )->run( $ids, new Environment( $type ) );
	}

	public function test_home_then_picked_pages_in_order_on_own_address_only() {
		$a = self::factory()->post->create();
		$b = self::factory()->post->create();

		$rows = $this->run_check( array( $a, $b ) );

		$this->assertSame( array( 0, $a, $b ), array_column( $rows, 'id' ) );
		$this->assertSame(
			array( home_url( '/' ), get_permalink( $a ), get_permalink( $b ) ),
			array_column( $this->requests, 0 )
		);
		$this->assertSame( Result::PASS, $rows[0]['result']->state() );
	}

	public function test_at_most_six_requests() {
		$ids = self::factory()->post->create_many( 8 );
		$this->run_check( $ids );
		$this->assertCount( 6, $this->requests );
	}

	public function test_logged_out_with_ten_second_timeout() {
		$this->run_check();
		$args = $this->requests[0][1];
		$this->assertSame( 10, $args['timeout'] );
		$this->assertSame( array(), $args['cookies'] );
		$this->assertSame( array(), $args['headers'] );
	}

	public function test_address_outside_home_is_not_requested() {
		$a = self::factory()->post->create();
		add_filter( 'post_link', fn() => 'http://evil.example/page' );
		add_filter( 'pre_post_link', fn() => 'http://evil.example/page' );

		$rows = $this->run_check( array( $a ) );

		$this->assertSame( VisitorCheck::NOT_REQUESTED, $rows[1]['status'] );
		$this->assertCount( 1, $this->requests );
	}

	public function test_errors_are_classified_and_other_pages_still_fetched() {
		$ids = self::factory()->post->create_many( 3 );

		$map = array(
			get_permalink( $ids[0] ) => new WP_Error( 'http_request_failed', 'Operation timed out after 10001 milliseconds' ),
			get_permalink( $ids[1] ) => new WP_Error( 'http_request_failed', 'cURL error 60: SSL certificate problem' ),
			get_permalink( $ids[2] ) => new WP_Error( 'http_request_failed', 'Something else' ),
		);

		$this->answer = fn( $url ) => $map[ $url ] ?? $this->page();

		$rows = $this->run_check( $ids );

		$this->assertSame( array( 200, -2, -3, 0 ), array_column( $rows, 'status' ) );
		$this->assertSame( 'Something else', $rows[3]['message'] );
		$this->assertSame( Result::NOT_CHECKED, $rows[1]['result']->state() );
		$this->assertCount( 4, $this->requests );
	}

	public function test_noindex_is_expected_on_staging_and_a_fix_on_production() {
		$this->answer = $this->page( '<meta name="robots" content="noindex">' );

		$this->assertSame( Result::EXPECTED, $this->run_check( array(), 'staging' )[0]['result']->state() );

		$prod = $this->run_check( array(), 'production' )[0]['result'];
		$this->assertSame( Result::FIX, $prod->state() );
		$this->assertStringContainsString( 'theme or plugin', $prod->cause() );

		update_option( 'blog_public', '0' );
		$prod = $this->run_check( array(), 'production' )[0]['result'];
		$this->assertStringContainsString( 'check 1', $prod->cause() );
		$this->assertStringContainsString( 'options-reading.php', $prod->link() );
	}

	public function test_near_the_time_limit_nothing_is_fetched() {
		$a = self::factory()->post->create();
		ini_set( 'max_execution_time', '30' ); // phpcs:ignore WordPress.PHP.IniSet
		$_SERVER['REQUEST_TIME_FLOAT'] = microtime( true ) - 20; // phpcs:ignore

		$rows = $this->run_check( array( $a ) );

		$this->assertSame( array( -4, -4 ), array_column( $rows, 'status' ) );
		$this->assertSame( array(), $this->requests );
	}
}
