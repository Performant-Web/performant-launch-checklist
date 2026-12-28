<?php
/**
 * Covers Admin\DismissNoticeAction (SPEC §7 v0.3 scope).
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist\Tests\Admin;

use Performant\LaunchChecklist\Admin\DashboardNotice;
use Performant\LaunchChecklist\Admin\DismissNoticeAction;
use WP_UnitTestCase;
use WPDieException;

/**
 * The "Dismiss for 30 days" post.
 */
class DismissNoticeActionTest extends WP_UnitTestCase {

	public function set_up() {
		parent::set_up();
		add_filter(
			'wp_redirect',
			static function ( $location, $status ) {
				throw new \RuntimeException( $status . ' ' . $location ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
			},
			10,
			2
		);
	}

	public function tear_down() {
		$_POST    = array();
		$_REQUEST = array();
		parent::tear_down();
	}

	private function post( ?string $nonce ): string {
		$_POST = array( 'action' => DashboardNotice::ACTION );
		if ( null !== $nonce ) {
			$_POST['_wpnonce'] = $nonce; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		}
		$_REQUEST = $_POST; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		try {
			( new DismissNoticeAction() )->handle();
		} catch ( \RuntimeException $redirect ) {
			return $redirect->getMessage();
		}
		return '';
	}

	private function assert_refused( int $user, ?string $nonce ): void {
		try {
			$this->post( $nonce );
			$this->fail( 'Not refused.' );
		} catch ( WPDieException $die ) {
			$this->assertSame( 403, $die->getCode() );
			$this->assertSame( '', get_user_meta( $user, DashboardNotice::META_KEY, true ) );
		}
	}

	public function test_an_administrator_with_a_nonce_stores_this_sites_timestamp_only() {
		$user = self::factory()->user->create( array( 'role' => 'administrator' ) );
		wp_set_current_user( $user );

		$redirect = $this->post( wp_create_nonce( DashboardNotice::ACTION ) );
		$stored   = get_user_meta( $user, DashboardNotice::META_KEY, true );

		$this->assertSame( array( get_current_blog_id() ), array_keys( $stored ) );
		$this->assertEqualsWithDelta( time(), $stored[ get_current_blog_id() ], 5 );
		$this->assertStringStartsWith( '303 ', $redirect );
		$this->assertStringEndsWith( 'wp-admin/index.php', $redirect );
	}

	public function test_a_missing_nonce_gets_403_and_stores_nothing() {
		$user = self::factory()->user->create( array( 'role' => 'administrator' ) );
		wp_set_current_user( $user );
		$this->assert_refused( $user, null );
	}

	public function test_a_wrong_nonce_gets_403_and_stores_nothing() {
		$user = self::factory()->user->create( array( 'role' => 'administrator' ) );
		wp_set_current_user( $user );
		$this->assert_refused( $user, wp_create_nonce( 'something_else' ) );
	}

	public function test_an_editor_gets_403_and_stores_nothing() {
		$user = self::factory()->user->create( array( 'role' => 'editor' ) );
		wp_set_current_user( $user );
		$this->assert_refused( $user, wp_create_nonce( DashboardNotice::ACTION ) );
	}
}
