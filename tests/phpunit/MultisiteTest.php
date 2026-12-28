<?php
/**
 * Multisite: each site checks itself, keeps its own ignore list, and there is no network screen
 * (SPEC §8 flow 6, §11, §12).
 *
 * @group multisite
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist\Tests;

use Performant\LaunchChecklist\Admin\IgnoreAction;
use Performant\LaunchChecklist\Admin\Screen;
use Performant\LaunchChecklist\Environment;
use Performant\LaunchChecklist\Ignored;
use Performant\LaunchChecklist\Lifecycle;
use Performant\LaunchChecklist\Registry;
use WP_UnitTestCase;

/**
 * Two sites: the main one and a second one. Skipped on single site; the multisite run of
 * bin/check --gate runs it.
 */
class MultisiteTest extends WP_UnitTestCase {

	/**
	 * The main site's id.
	 *
	 * @var int
	 */
	private int $first = 0;

	/**
	 * The second site's id.
	 *
	 * @var int
	 */
	private int $second = 0;

	/**
	 * Saved globals, restored in tear_down().
	 *
	 * @var array<string, mixed>
	 */
	private array $saved = array();

	public function set_up() {
		parent::set_up();
		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'Multisite only' );
		}

		$this->saved = array(
			'current_screen' => $GLOBALS['current_screen'] ?? null,
			'submenu'        => $GLOBALS['submenu'] ?? array(),
		);

		$this->first  = get_current_blog_id();
		$this->second = self::factory()->blog->create();
		// WordPress adds a menu entry only for a user who may manage options: the screen is for admins.
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$GLOBALS['submenu'] = array(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- the menu list is reset per test.
	}

	public function tear_down() {
		if ( is_multisite() ) {
			while ( ms_is_switched() ) {
				restore_current_blog();
			}
			if ( null === $this->saved['current_screen'] ) {
				unset( $GLOBALS['current_screen'] );
			} else {
				$GLOBALS['current_screen'] = $this->saved['current_screen']; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- put back as it was.
			}
			$GLOBALS['submenu'] = $this->saved['submenu']; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- put back as it was.
		}
		$_POST    = array();
		$_REQUEST = array();
		parent::tear_down();
	}

	public function test_no_menu_is_registered_in_the_network_admin() {
		$this->set_network_admin( true );

		( new Screen() )->register();

		$this->assertFalse( $this->tools_menu_has_ours() );
	}

	public function test_the_site_menu_is_registered_outside_the_network_admin() {
		// Control: without it, the network test above could pass for the wrong reason.
		$this->set_network_admin( false );

		( new Screen() )->register();

		$this->assertTrue( $this->tools_menu_has_ours() );
	}

	public function test_each_site_reports_its_own_search_engine_setting() {
		$this->set_on( $this->first, 'blog_public', '1' );
		$this->set_on( $this->second, 'blog_public', '0' );

		$this->assertStringContainsString( '<td>Search engines</td><td>Pass</td>', $this->screen_on( $this->first ) );
		$this->assertStringContainsString( '<td>Search engines</td><td>Fix</td>', $this->screen_on( $this->second ) );
	}

	public function test_ignoring_on_one_site_leaves_the_other_sites_list_empty() {
		$this->set_on( $this->second, 'blog_public', '0' );
		switch_to_blog( $this->second );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		add_filter(
			'wp_redirect',
			static function ( $location, $status ) {
				throw new \RuntimeException( $status . ' ' . $location ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
			},
			10,
			2
		);

		$redirect = $this->post_ignore_noindex();

		$this->assertStringStartsWith( '303 ', $redirect );
		$this->assertSame( array( 'noindex' ), ( new Ignored() )->all() );
		restore_current_blog();
		$this->assertSame( array(), ( new Ignored() )->all(), 'The first site must keep its own, empty, list.' );
	}

	public function test_a_plugin_active_on_one_site_only_is_active_there_and_not_on_the_other() {
		// Limit: the test harness loads the plugin on every site, so the Tools entry itself cannot be
		// seen absent here. This proves only the per-site activation state that WordPress loads from.
		$plugin = plugin_basename( dirname( __DIR__, 2 ) . '/performant-launch-checklist.php' );
		$this->set_on( $this->second, 'active_plugins', array( $plugin ) );

		switch_to_blog( $this->second );
		$on_second = is_plugin_active( $plugin );
		restore_current_blog();
		switch_to_blog( $this->first );
		$on_first = is_plugin_active( $plugin );
		restore_current_blog();

		$this->assertTrue( $on_second );
		$this->assertFalse( $on_first );
	}

	public function test_uninstall_removes_v03_stores_only_on_the_site_that_does_not_keep_data() {
		$dismissed = 'perflaunch_dismissed_noindex_notice';
		$both      = self::factory()->user->create();
		$only_two  = self::factory()->user->create();
		update_user_meta(
			$both,
			$dismissed,
			array(
				$this->first  => 100,
				$this->second => 200,
			)
		);
		update_user_meta( $only_two, $dismissed, array( $this->second => 200 ) );
		$this->set_on( $this->first, 'perflaunch_visitor_check', array( 'checked' => 1 ) );
		$this->set_on( $this->second, 'perflaunch_visitor_check', array( 'checked' => 2 ) );
		$this->set_on( $this->first, 'perflaunch_keep_data', '1' );

		Lifecycle::uninstall();

		switch_to_blog( $this->first );
		$this->assertSame( array( 'checked' => 1 ), get_option( 'perflaunch_visitor_check', 'missing' ) );
		switch_to_blog( $this->second );
		$this->assertSame( 'missing', get_option( 'perflaunch_visitor_check', 'missing' ) );
		restore_current_blog();
		restore_current_blog();
		$this->assertSame( array( $this->first => 100 ), get_user_meta( $both, $dismissed, true ) );
		$this->assertFalse( metadata_exists( 'user', $only_two, $dismissed ), 'A user dismissed only on site 2 keeps no row.' );
	}

	/**
	 * Set a set-level option on one site and leave that site.
	 *
	 * @param int    $blog_id Site id.
	 * @param string $option  Option name.
	 * @param mixed  $value   Value.
	 */
	private function set_on( int $blog_id, string $option, $value ): void {
		switch_to_blog( $blog_id );
		update_option( $option, $value, false );
		restore_current_blog();
	}

	/**
	 * Render the screen as one site sees it.
	 *
	 * @param int $blog_id Site id.
	 */
	private function screen_on( int $blog_id ): string {
		switch_to_blog( $blog_id );
		$env = new Environment( 'production' );
		ob_start();
		( new Screen() )->print_page( $env, ( new Registry() )->run( $env, new Ignored() ) );
		$html = (string) ob_get_clean();
		restore_current_blog();

		return $html;
	}

	/**
	 * Post "Ignore this one" for noindex as the current user, stopping at the redirect.
	 *
	 * @return string The redirect's status and location, or '' when there was none.
	 */
	private function post_ignore_noindex(): string {
		$nonce    = wp_create_nonce( IgnoreAction::nonce_action( IgnoreAction::IGNORE, 'noindex' ) );
		$_POST    = array(
			'action'   => IgnoreAction::IGNORE,
			'check'    => 'noindex',
			'_wpnonce' => $nonce,
		);
		$_REQUEST = $_POST; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- the test builds the request.

		try {
			( new IgnoreAction() )->ignore();
		} catch ( \RuntimeException $redirect ) {
			return $redirect->getMessage();
		}

		return '';
	}

	/**
	 * Fake the admin context: is_network_admin() asks the current screen.
	 *
	 * @param bool $network Whether this is the network admin.
	 */
	private function set_network_admin( bool $network ): void {
		// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- is_network_admin() reads this global; there is no other way to fake the context.
		$GLOBALS['current_screen'] = new class( $network ) {
			/**
			 * Whether the fake context is the network admin.
			 *
			 * @var bool
			 */
			private bool $network;

			public function __construct( bool $network ) {
				$this->network = $network;
			}

			public function in_admin( $admin = null ): bool {
				return $this->network && 'network' === $admin;
			}
		};
	}

	private function tools_menu_has_ours(): bool {
		foreach ( $GLOBALS['submenu']['tools.php'] ?? array() as $item ) {
			if ( Screen::SLUG === $item[2] ) {
				return true;
			}
		}

		return false;
	}
}
