<?php
/**
 * Covers Admin\DashboardNotice (SPEC §7 v0.3 scope).
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist\Tests;

use Performant\LaunchChecklist\Admin\DashboardNotice;
use Performant\LaunchChecklist\Environment;
use Performant\LaunchChecklist\Registry;
use Performant\LaunchChecklist\Ignored;
use WP_UnitTestCase;

/**
 * When the Dashboard notice shows, and when it does not.
 */
class DashboardNoticeTest extends WP_UnitTestCase {

	/**
	 * The administrator.
	 *
	 * @var int
	 */
	private int $admin;

	public function set_up() {
		parent::set_up();
		$this->admin = self::factory()->user->create( array( 'role' => 'administrator' ) );
		wp_set_current_user( $this->admin );
		update_option( 'blog_public', '0' );
	}

	public function tear_down() {
		unset( $GLOBALS['current_screen'] );
		remove_all_actions( 'load-index.php' );
		parent::tear_down();
	}

	private function html( string $type = 'production' ): string {
		ob_start();
		( new DashboardNotice( new Environment( $type ) ) )->print_notice();
		return (string) ob_get_clean();
	}

	private function dismiss( int $user, int $blog, int $age_days ): void {
		update_user_meta( $user, DashboardNotice::META_KEY, array( $blog => time() - $age_days * DAY_IN_SECONDS ) );
	}

	public function test_shown_to_an_administrator_on_production() {
		$html = $this->html();
		$this->assertStringContainsString( 'notice-warning', $html );
		$this->assertStringNotContainsString( 'is-dismissible', $html );
		$this->assertStringContainsString( 'options-reading.php', $html );
		$this->assertStringContainsString( 'page=performant-launch-checklist', $html );
		$this->assertStringContainsString( 'Dismiss for 30 days', $html );
		$this->assertStringContainsString( 'perflaunch_dismiss_noindex_notice', $html );
	}

	/**
	 * Not shown outside production.
	 *
	 * @dataProvider non_production
	 * @param string $type Environment type.
	 */
	public function test_not_shown_outside_production( string $type ) {
		$this->assertSame( '', $this->html( $type ) );
	}

	public function non_production(): array {
		return array( array( 'staging' ), array( 'development' ), array( 'local' ) );
	}

	public function test_not_shown_when_the_site_is_open_to_search_engines() {
		update_option( 'blog_public', '1' );
		$this->assertSame( '', $this->html() );
	}

	public function test_not_shown_to_an_editor() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		$this->assertSame( '', $this->html() );
	}

	public function test_not_shown_in_the_network_admin() {
		set_current_screen( 'dashboard-network' );
		$this->assertSame( '', $this->html() );
	}

	public function test_not_shown_when_noindex_is_ignored() {
		( new Ignored() )->add( 'noindex', ( new Registry() )->ids() );
		$this->assertSame( '', $this->html() );
	}

	public function test_not_shown_one_day_after_a_dismissal_but_shown_after_31() {
		$this->dismiss( $this->admin, get_current_blog_id(), 1 );
		$this->assertSame( '', $this->html() );

		$this->dismiss( $this->admin, get_current_blog_id(), 31 );
		$this->assertNotSame( '', $this->html() );
	}

	public function test_a_value_of_the_wrong_shape_counts_as_not_dismissed() {
		update_user_meta( $this->admin, DashboardNotice::META_KEY, 'yesterday' );
		$this->assertNotSame( '', $this->html() );
	}

	public function test_only_the_dashboard_hooks_it() {
		$this->assertFalse( has_action( 'admin_notices', array( DashboardNotice::class, 'print_notice' ) ) );
		do_action( 'load-edit.php' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound,WordPress.NamingConventions.ValidHookName.UseUnderscores
		$this->assertCount( 0, $this->our_notice_callbacks() );
		do_action( 'load-index.php' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound,WordPress.NamingConventions.ValidHookName.UseUnderscores
		$this->assertCount( 1, $this->our_notice_callbacks() );
	}

	/**
	 * Our admin_notices callbacks.
	 *
	 * @return array
	 */
	private function our_notice_callbacks(): array {
		global $wp_filter;
		$found = array();
		foreach ( isset( $wp_filter['admin_notices'] ) ? $wp_filter['admin_notices']->callbacks : array() as $entries ) {
			foreach ( $entries as $entry ) {
				$cb = $entry['function'];
				if ( is_array( $cb ) && $cb[0] instanceof DashboardNotice ) {
					$found[] = $cb;
				}
			}
		}
		return $found;
	}

	/**
	 * Per-site dismissal.
	 *
	 * @group multisite
	 */
	public function test_a_dismissal_on_site_2_does_not_hide_it_on_site_1() {
		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'Multisite only.' );
		}
		$site1 = get_current_blog_id();
		$site2 = self::factory()->blog->create();
		$this->dismiss( $this->admin, $site2, 1 );

		$this->assertNotSame( '', $this->html() );

		switch_to_blog( $site2 );
		update_option( 'blog_public', '0' );
		$this->assertSame( '', $this->html() );
		restore_current_blog();
		$this->assertSame( $site1, get_current_blog_id() );
	}
}
