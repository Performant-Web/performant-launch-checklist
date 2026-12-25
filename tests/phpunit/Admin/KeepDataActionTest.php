<?php
/**
 * Covers Admin\KeepDataAction (SPEC §14).
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist\Tests\Admin;

use Performant\LaunchChecklist\Admin\KeepDataAction;
use WP_UnitTestCase;
use WPDieException;

/**
 * The "keep data" form post.
 */
class KeepDataActionTest extends WP_UnitTestCase {

	private const OPTION = 'perflaunch_keep_data';

	private const MISSING = '__perflaunch_missing__';

	public function set_up() {
		parent::set_up();
		// The handler ends in a redirect and exit; the test stops it at the redirect instead.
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

	public function test_ticking_stores_one_not_autoloaded() {
		$this->as_role( 'administrator' );
		$this->post( true, wp_create_nonce( KeepDataAction::ACTION ) );

		$this->assertSame( '1', get_option( self::OPTION, self::MISSING ) );
		$this->assertFalse( $this->is_autoloaded() );
	}

	public function test_unticking_deletes_the_option() {
		update_option( self::OPTION, '1', false );
		$this->as_role( 'administrator' );
		$this->post( false, wp_create_nonce( KeepDataAction::ACTION ) );

		$this->assertSame( self::MISSING, get_option( self::OPTION, self::MISSING ) );
	}

	public function test_redirects_back_to_the_screen_with_303() {
		$this->as_role( 'administrator' );
		$redirect = $this->post( true, wp_create_nonce( KeepDataAction::ACTION ) );

		$this->assertStringStartsWith( '303 ', $redirect );
		$this->assertStringContainsString( 'tools.php?page=performant-launch-checklist', $redirect );
	}

	public function test_an_editor_gets_403_and_nothing_is_stored() {
		$this->as_role( 'editor' );
		$this->assert_refused( true, wp_create_nonce( KeepDataAction::ACTION ) );
	}

	public function test_a_missing_nonce_gets_403_and_nothing_is_stored() {
		$this->as_role( 'administrator' );
		$this->assert_refused( true, null );
	}

	public function test_a_wrong_nonce_gets_403_and_nothing_is_stored() {
		$this->as_role( 'administrator' );
		$this->assert_refused( true, 'not-a-nonce' );
	}

	public function test_a_refused_untick_keeps_the_option() {
		update_option( self::OPTION, '1', false );
		$this->as_role( 'editor' );

		try {
			$this->post( false, wp_create_nonce( KeepDataAction::ACTION ) );
			$this->fail( 'Not refused.' );
		} catch ( WPDieException $die ) {
			$this->assertSame( '1', get_option( self::OPTION, self::MISSING ) );
		}
	}

	private function assert_refused( bool $ticked, ?string $nonce ): void {
		try {
			$this->post( $ticked, $nonce );
			$this->fail( 'Not refused.' );
		} catch ( WPDieException $die ) {
			$this->assertSame( 403, $die->getCode() );
			$this->assertSame( self::MISSING, get_option( self::OPTION, self::MISSING ) );
		}
	}

	/**
	 * Post the form and stop at the redirect that ends a successful post.
	 *
	 * @param bool        $ticked Whether the box is ticked.
	 * @param string|null $nonce  The nonce, or null for none.
	 * @return string The redirect's status and location, or '' when there was none.
	 */
	private function post( bool $ticked, ?string $nonce ): string {
		$_POST = array();
		if ( $ticked ) {
			$_POST[ self::OPTION ] = '1';
		}
		if ( null !== $nonce ) {
			$_POST['_wpnonce'] = $nonce;
		}
		$_REQUEST = $_POST; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- the test builds the request.

		try {
			( new KeepDataAction() )->handle();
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

	private function is_autoloaded(): bool {
		global $wpdb;

		$autoload = $wpdb->get_var( $wpdb->prepare( "SELECT autoload FROM {$wpdb->options} WHERE option_name = %s", self::OPTION ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		return in_array( $autoload, wp_autoload_values_to_autoload(), true );
	}
}
