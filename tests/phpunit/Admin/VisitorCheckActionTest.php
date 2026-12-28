<?php
/**
 * Covers Admin\VisitorCheckAction (SPEC §7 "Visitor check", flow 9).
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist\Tests\Admin;

use Performant\LaunchChecklist\Admin\VisitorCheckAction;
use Performant\LaunchChecklist\VisitorResult;
use WP_UnitTestCase;
use WPDieException;

/**
 * The run and pick-pages posts.
 */
class VisitorCheckActionTest extends WP_UnitTestCase {

	private const OPTION = 'perflaunch_visitor_check';

	private const MISSING = '__perflaunch_missing__';

	/**
	 * Requests that reached pre_http_request.
	 *
	 * @var int
	 */
	private int $requests = 0;

	public function set_up() {
		parent::set_up();
		$this->requests = 0;
		add_filter(
			'wp_redirect',
			static function ( $location, $status ) {
				throw new \RuntimeException( $status . ' ' . $location ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
			},
			10,
			2
		);
		add_filter(
			'pre_http_request',
			function () {
				++$this->requests;
				return array(
					'headers'  => array(),
					'body'     => '<html><head></head><body>hi</body></html>',
					'response' => array(
						'code'    => 200,
						'message' => 'OK',
					),
					'cookies'  => array(),
				);
			}
		);
	}

	public function tear_down() {
		$_POST    = array();
		$_REQUEST = array();
		parent::tear_down();
	}

	public function test_run_refusals_fetch_and_store_nothing() {
		$cases = array(
			'no nonce'    => array( 'administrator', null ),
			'other nonce' => array( 'administrator', wp_create_nonce( VisitorCheckAction::PAGES ) ),
			'an editor'   => array( 'editor', 'real' ),
		);
		foreach ( $cases as $label => $case ) {
			$this->as_role( $case[0] );
			$nonce = 'real' === $case[1] ? wp_create_nonce( VisitorCheckAction::RUN ) : $case[1];
			try {
				$this->post( 'run', array(), $nonce );
				$this->fail( $label . ' was not refused.' );
			} catch ( WPDieException $die ) {
				$this->assertSame( 403, $die->getCode(), $label );
			}
			$this->assertSame( 0, $this->requests, $label );
			$this->assertSame( self::MISSING, get_option( self::OPTION, self::MISSING ), $label );
		}
	}

	public function test_pages_refusals_store_nothing() {
		$page = self::factory()->post->create( array( 'post_type' => 'page' ) );
		$this->as_role( 'editor' );
		try {
			$this->post( 'pages', array( $page ), wp_create_nonce( VisitorCheckAction::PAGES ) );
			$this->fail( 'Not refused.' );
		} catch ( WPDieException $die ) {
			$this->assertSame( 403, $die->getCode() );
		}
		$this->as_role( 'administrator' );
		try {
			$this->post( 'pages', array( $page ), wp_create_nonce( VisitorCheckAction::RUN ) );
			$this->fail( 'Not refused.' );
		} catch ( WPDieException $die ) {
			$this->assertSame( 403, $die->getCode() );
		}
		$this->assertSame( self::MISSING, get_option( self::OPTION, self::MISSING ) );
	}

	public function test_a_sixth_page_is_refused_and_nothing_stored() {
		$this->as_role( 'administrator' );
		$ids      = self::factory()->post->create_many( 6, array( 'post_type' => 'page' ) );
		$redirect = $this->post( 'pages', $ids, wp_create_nonce( VisitorCheckAction::PAGES ) );

		$this->assertStringContainsString( 'perflaunch_msg=pages_too_many', $redirect );
		$this->assertSame( self::MISSING, get_option( self::OPTION, self::MISSING ) );
	}

	public function test_draft_private_and_attachment_are_not_stored() {
		$this->as_role( 'administrator' );
		$ok         = self::factory()->post->create( array( 'post_type' => 'page' ) );
		$draft      = self::factory()->post->create( array( 'post_status' => 'draft' ) );
		$private    = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_status' => 'private',
			)
		);
		$attachment = self::factory()->attachment->create();

		$redirect = $this->post( 'pages', array( $ok, $draft, $private, $attachment ), wp_create_nonce( VisitorCheckAction::PAGES ) );

		$this->assertSame( array( $ok ), ( new VisitorResult() )->load()['pages'] );
		$this->assertStringContainsString( 'skipped=3', $redirect );
	}

	public function test_an_address_resolves_and_front_page_and_duplicates_are_dropped() {
		$this->as_role( 'administrator' );
		$page  = self::factory()->post->create( array( 'post_type' => 'page' ) );
		$front = self::factory()->post->create( array( 'post_type' => 'page' ) );
		update_option( 'page_on_front', $front );
		update_option( 'show_on_front', 'page' );

		$this->post( 'pages', array( get_permalink( $page ), (string) $page, '', (string) $front ), wp_create_nonce( VisitorCheckAction::PAGES ) );

		$this->assertSame( array( $page ), ( new VisitorResult() )->load()['pages'] );
	}

	public function test_a_valid_run_stores_the_time_and_one_line_per_page() {
		$this->as_role( 'administrator' );
		$page = self::factory()->post->create( array( 'post_type' => 'page' ) );
		( new VisitorResult() )->save_pages( array( $page ) );

		$redirect = $this->post( 'run', array(), wp_create_nonce( VisitorCheckAction::RUN ) );
		$stored   = ( new VisitorResult() )->load();

		$this->assertStringStartsWith( '303 ', $redirect );
		$this->assertSame( 2, $this->requests );
		$this->assertCount( 2, $stored['results'] );
		$this->assertEqualsWithDelta( time(), $stored['ran_at'], 5 );
	}

	public function test_a_run_costs_at_most_two_queries_of_our_own() {
		global $wpdb;
		$this->as_role( 'administrator' );
		$nonce = wp_create_nonce( VisitorCheckAction::RUN );
		$_POST = array( '_wpnonce' => $nonce );

		// Warm what WordPress itself reads (capabilities, site options, the environment), so only our option counts.
		current_user_can( 'manage_options' );
		\Performant\LaunchChecklist\Environment::from_wordpress();
		get_option( 'blog_public' );
		home_url( '/' );
		get_option( 'page_on_front' );

		$before = $wpdb->num_queries;
		try {
			( new VisitorCheckAction() )->run();
		} catch ( \RuntimeException $redirect ) {
			unset( $redirect );
		}
		$this->assertLessThanOrEqual( 2, $wpdb->num_queries - $before );
	}

	/**
	 * Post a form and stop at the redirect.
	 *
	 * @param string      $which 'run' or 'pages'.
	 * @param array       $picks Page fields.
	 * @param string|null $nonce Nonce or null.
	 * @return string Redirect status and location.
	 */
	private function post( string $which, array $picks, ?string $nonce ): string {
		$_POST = array( 'perflaunch_pages' => array_map( 'strval', $picks ) );
		if ( null !== $nonce ) {
			$_POST['_wpnonce'] = $nonce;
		}
		$_REQUEST = $_POST; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- the test builds the request.

		try {
			$action = new VisitorCheckAction();
			'run' === $which ? $action->run() : $action->pages();
		} catch ( \RuntimeException $redirect ) {
			return $redirect->getMessage();
		}
		return '';
	}

	private function as_role( string $role ): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => $role ) ) );
		if ( 'administrator' === $role && is_multisite() ) {
			grant_super_admin( get_current_user_id() );
		}
	}
}
