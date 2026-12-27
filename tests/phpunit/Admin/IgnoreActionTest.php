<?php
/**
 * Covers Admin\IgnoreAction (SPEC §8 flow 3).
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist\Tests\Admin;

use Performant\LaunchChecklist\Admin\IgnoreAction;
use Performant\LaunchChecklist\Admin\Screen;
use Performant\LaunchChecklist\Environment;
use Performant\LaunchChecklist\Ignored;
use Performant\LaunchChecklist\Registry;
use Performant\LaunchChecklist\Result;
use Performant\LaunchChecklist\Summary;
use Performant\LaunchChecklist\Tests\FakeCheck;
use WP_UnitTestCase;
use WPDieException;

require_once __DIR__ . '/../FakeCheck.php';

/**
 * "Ignore this one" and "Stop ignoring".
 */
class IgnoreActionTest extends WP_UnitTestCase {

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
		$_GET     = array();
		remove_all_filters( 'perflaunch_checks' );
		parent::tear_down();
	}

	public function test_an_admin_can_ignore_a_check_added_through_the_filter() {
		$this->add_extra_check();
		$env    = new Environment( 'production' );
		$before = ( new Summary() )->count_fixes( ( new Registry() )->run( $env, new Ignored() ) );

		$this->as_role( 'administrator' );
		$redirect = $this->post( IgnoreAction::IGNORE, 'extra', $this->nonce( IgnoreAction::IGNORE, 'extra' ) );

		$this->assertSame( array( 'extra' ), ( new Ignored() )->all() );
		$this->assertStringStartsWith( '303 ', $redirect );
		$this->assertStringNotContainsString( 'perflaunch_msg=unknown', $redirect );

		$results = ( new Registry() )->run( $env, new Ignored() );
		$this->assertSame( Result::IGNORED, $results['extra']->state() );
		$this->assertSame( $before - 1, ( new Summary() )->count_fixes( $results ) );
	}

	public function test_ignoring_an_unknown_id_stores_nothing_and_says_unknown() {
		$this->as_role( 'administrator' );
		$redirect = $this->post( IgnoreAction::IGNORE, 'extra', $this->nonce( IgnoreAction::IGNORE, 'extra' ) );

		$this->assertSame( array(), ( new Ignored() )->all() );
		$this->assertStringContainsString( 'perflaunch_msg=unknown', $redirect );
	}

	public function test_an_editor_posting_a_filter_added_id_gets_403_and_nothing_is_stored() {
		$this->add_extra_check();
		$this->as_role( 'editor' );
		$this->assert_refused( IgnoreAction::IGNORE, 'extra', $this->nonce( IgnoreAction::IGNORE, 'extra' ) );
	}

	public function test_an_admin_without_a_nonce_posting_a_filter_added_id_gets_403() {
		$this->add_extra_check();
		$this->as_role( 'administrator' );
		$this->assert_refused( IgnoreAction::IGNORE, 'extra', null );
	}

	private function add_extra_check(): void {
		add_filter(
			'perflaunch_checks',
			static function ( array $checks ): array {
				$checks[] = new FakeCheck( 'extra', Result::fix( 'Extra needs a fix.' ) );
				return $checks;
			}
		);
	}

	public function test_an_admin_with_a_valid_nonce_ignores_noindex() {
		$this->as_role( 'administrator' );
		$redirect = $this->post( IgnoreAction::IGNORE, 'noindex', $this->nonce( IgnoreAction::IGNORE, 'noindex' ) );

		$this->assertSame( array( 'noindex' ), ( new Ignored() )->all() );
		$this->assertStringStartsWith( '303 ', $redirect );
		$this->assertStringEndsWith( 'tools.php?page=performant-launch-checklist', $redirect );
	}

	public function test_an_editor_gets_403_and_nothing_is_stored() {
		$this->as_role( 'editor' );
		$this->assert_refused( IgnoreAction::IGNORE, 'noindex', $this->nonce( IgnoreAction::IGNORE, 'noindex' ) );
	}

	public function test_a_missing_nonce_gets_403_and_nothing_is_stored() {
		$this->as_role( 'administrator' );
		$this->assert_refused( IgnoreAction::IGNORE, 'noindex', null );
	}

	public function test_a_nonce_for_another_check_gets_403() {
		$this->as_role( 'administrator' );
		$this->assert_refused( IgnoreAction::IGNORE, 'noindex', $this->nonce( IgnoreAction::IGNORE, 'tagline' ) );
	}

	public function test_an_unknown_id_stores_nothing_and_says_so() {
		$this->as_role( 'administrator' );
		$redirect = $this->post( IgnoreAction::IGNORE, 'bogus', $this->nonce( IgnoreAction::IGNORE, 'bogus' ) );

		$this->assertSame( array(), ( new Ignored() )->all() );
		$this->assertFalse( get_option( 'perflaunch_ignored' ) );
		$this->assertStringContainsString( 'perflaunch_msg=unknown', $redirect );
	}

	public function test_unignore_removes_it() {
		( new Ignored() )->add( 'noindex', ( new Registry() )->ids() );
		$this->as_role( 'administrator' );
		$redirect = $this->post( IgnoreAction::UNIGNORE, 'noindex', $this->nonce( IgnoreAction::UNIGNORE, 'noindex' ) );

		$this->assertSame( array(), ( new Ignored() )->all() );
		$this->assertStringStartsWith( '303 ', $redirect );
	}

	public function test_an_editor_cannot_unignore() {
		( new Ignored() )->add( 'noindex', ( new Registry() )->ids() );
		$this->as_role( 'editor' );

		try {
			$this->post( IgnoreAction::UNIGNORE, 'noindex', $this->nonce( IgnoreAction::UNIGNORE, 'noindex' ) );
			$this->fail( 'Not refused.' );
		} catch ( WPDieException $die ) {
			$this->assertSame( 403, $die->getCode() );
			$this->assertSame( array( 'noindex' ), ( new Ignored() )->all() );
		}
	}

	public function test_screen_shows_ignore_on_a_fix_and_stop_ignoring_once_ignored() {
		$this->as_role( 'administrator' );
		update_option( 'blog_public', '0' );

		$html = $this->render();
		$this->assertStringContainsString( 'name="action" value="perflaunch_ignore"', $html );
		$this->assertStringContainsString( 'name="check" value="noindex"', $html );
		$this->assertStringNotContainsString( 'Stop ignoring', $html );

		( new Ignored() )->add( 'noindex', ( new Registry() )->ids() );
		$html = $this->render();
		$this->assertStringContainsString( '<td>Ignored</td>', $html );
		$this->assertStringContainsString( 'value="Stop ignoring"', $html );
		$this->assertStringContainsString( 'name="action" value="perflaunch_unignore"', $html );
	}

	public function test_screen_says_when_the_id_was_unknown() {
		$_GET['perflaunch_msg'] = 'unknown';
		$this->assertStringContainsString( 'That check is not one we know', $this->render() );
	}

	private function render(): string {
		$env = new Environment( 'production' );
		ob_start();
		( new Screen() )->print_page( $env, ( new Registry() )->run( $env, new Ignored() ) );
		return (string) ob_get_clean();
	}

	private function assert_refused( string $action, string $id, ?string $nonce ): void {
		try {
			$this->post( $action, $id, $nonce );
			$this->fail( 'Not refused.' );
		} catch ( WPDieException $die ) {
			$this->assertSame( 403, $die->getCode() );
			$this->assertFalse( get_option( 'perflaunch_ignored' ) );
		}
	}

	private function nonce( string $action, string $id ): string {
		return wp_create_nonce( IgnoreAction::nonce_action( $action, $id ) );
	}

	/**
	 * Post the form and stop at the redirect that ends the handler.
	 *
	 * @param string      $action perflaunch_ignore or perflaunch_unignore.
	 * @param string      $id     Check id.
	 * @param string|null $nonce  The nonce, or null for none.
	 * @return string The redirect's status and location, or '' when there was none.
	 */
	private function post( string $action, string $id, ?string $nonce ): string {
		$_POST = array(
			'action' => $action,
			'check'  => $id,
		);
		if ( null !== $nonce ) {
			$_POST['_wpnonce'] = $nonce;
		}
		$_REQUEST = $_POST; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- the test builds the request.

		$handler = new IgnoreAction();
		try {
			if ( IgnoreAction::IGNORE === $action ) {
				$handler->ignore();
			} else {
				$handler->unignore();
			}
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
