<?php
/**
 * Activation, deactivation and uninstall (SPEC §14, CORE C12).
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist\Tests;

use Performant\LaunchChecklist\Lifecycle;
use WP_UnitTestCase;

/**
 * Covers Lifecycle.
 */
class LifecycleTest extends WP_UnitTestCase {

	private const OPTION = 'perflaunch_ignored';

	private const KEEP = 'perflaunch_keep_data';

	private const VISITOR_CHECK = 'perflaunch_visitor_check';

	private const DISMISSED = 'perflaunch_dismissed_noindex_notice';

	/**
	 * Returned by get_option() when the option is absent (false is a real stored value elsewhere).
	 */
	private const MISSING = '__perflaunch_missing__';

	public function test_activation_adds_no_option_post_cron_event_or_transient() {
		$options_before = $this->option_names();
		$posts_before   = $this->post_count();
		$cron_before    = _get_cron_array();

		Lifecycle::activate();

		$this->assertSame( $options_before, $this->option_names() );
		$this->assertSame( $posts_before, $this->post_count() );
		$this->assertSame( $cron_before, _get_cron_array() );
	}

	public function test_deactivation_then_activation_keeps_the_ignore_list() {
		update_option( self::OPTION, array( 'tagline' ), false );

		Lifecycle::deactivate();
		Lifecycle::activate();

		$this->assertSame( array( 'tagline' ), get_option( self::OPTION, self::MISSING ) );
	}

	public function test_uninstall_removes_the_ignore_list() {
		update_option( self::OPTION, array( 'tagline' ), false );

		Lifecycle::uninstall();

		$this->assertSame( self::MISSING, get_option( self::OPTION, self::MISSING ) );
	}

	public function test_uninstall_with_keep_data_keeps_the_ignore_list_and_the_choice() {
		update_option( self::OPTION, array( 'tagline' ), false );
		update_option( self::KEEP, '1', false );

		Lifecycle::uninstall();

		$this->assertSame( array( 'tagline' ), get_option( self::OPTION, self::MISSING ) );
		$this->assertSame( '1', get_option( self::KEEP, self::MISSING ) );
	}

	public function test_uninstall_without_keep_data_removes_both() {
		update_option( self::OPTION, array( 'tagline' ), false );
		update_option( self::KEEP, 'yes', false ); // Anything but '1' is not a choice to keep.

		Lifecycle::uninstall();

		$this->assertSame( self::MISSING, get_option( self::OPTION, self::MISSING ) );
		$this->assertSame( self::MISSING, get_option( self::KEEP, self::MISSING ) );
	}

	public function test_uninstall_removes_the_ignore_list_on_every_site() {
		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'Needs multisite: runs in the multisite run of bin/check.' );
		}

		$first  = get_current_blog_id();
		$second = self::factory()->blog->create();
		$this->set_ignored_on( $first );
		$this->set_ignored_on( $second );

		Lifecycle::uninstall();

		$this->assertSame( self::MISSING, $this->option_on( $first, self::OPTION ) );
		$this->assertSame( self::MISSING, $this->option_on( $second, self::OPTION ) );
	}

	public function test_uninstall_keeps_data_only_on_the_site_that_chose_it() {
		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'Needs multisite: runs in the multisite run of bin/check.' );
		}

		$first  = get_current_blog_id();
		$second = self::factory()->blog->create();
		$this->set_ignored_on( $first );
		$this->set_ignored_on( $second );
		switch_to_blog( $first );
		update_option( self::KEEP, '1', false );
		restore_current_blog();

		Lifecycle::uninstall();

		$this->assertSame( array( 'tagline' ), $this->option_on( $first, self::OPTION ) );
		$this->assertSame( '1', $this->option_on( $first, self::KEEP ) );
		$this->assertSame( self::MISSING, $this->option_on( $second, self::OPTION ) );
		$this->assertSame( self::MISSING, $this->option_on( $second, self::KEEP ) );
	}

	public function test_uninstall_removes_the_visitor_check_and_every_users_dismissal() {
		$users = $this->seed_v03_stores();

		Lifecycle::uninstall();

		$this->assertSame( self::MISSING, get_option( self::VISITOR_CHECK, self::MISSING ) );
		foreach ( $users as $user ) {
			$this->assertFalse( metadata_exists( 'user', $user, self::DISMISSED ), 'A user still has a dismissal row.' );
		}
	}

	public function test_uninstall_with_keep_data_keeps_the_visitor_check_and_the_dismissals() {
		$users = $this->seed_v03_stores();
		update_option( self::KEEP, '1', false );

		Lifecycle::uninstall();

		$this->assertSame( array( 'checked' => 1 ), get_option( self::VISITOR_CHECK, self::MISSING ) );
		foreach ( $users as $user ) {
			$this->assertSame( array( get_current_blog_id() => 1700000000 ), get_user_meta( $user, self::DISMISSED, true ) );
		}
	}

	public function test_deactivation_keeps_the_visitor_check_and_the_dismissals() {
		$users = $this->seed_v03_stores();

		Lifecycle::deactivate();

		$this->assertSame( array( 'checked' => 1 ), get_option( self::VISITOR_CHECK, self::MISSING ) );
		foreach ( $users as $user ) {
			$this->assertSame( array( get_current_blog_id() => 1700000000 ), get_user_meta( $user, self::DISMISSED, true ) );
		}
	}

	/**
	 * Seeds the v0.3 stores directly: the visitor check option and two users' dismissals of this site.
	 *
	 * @return int[] The users' ids.
	 */
	private function seed_v03_stores(): array {
		update_option( self::VISITOR_CHECK, array( 'checked' => 1 ), false );
		$users = self::factory()->user->create_many( 2 );
		foreach ( $users as $user ) {
			update_user_meta( $user, self::DISMISSED, array( get_current_blog_id() => 1700000000 ) );
		}

		return $users;
	}

	/**
	 * Names of every option row, including transients and options that are not autoloaded.
	 *
	 * @return string[]
	 */
	private function option_names(): array {
		global $wpdb;

		// Reads the table itself so that options outside the cache are seen too; a fixed query, nothing user-supplied.
		return $wpdb->get_col( "SELECT option_name FROM {$wpdb->options} ORDER BY option_name" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	private function post_count(): int {
		global $wpdb;

		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	private function set_ignored_on( int $blog_id ): void {
		switch_to_blog( $blog_id );
		update_option( self::OPTION, array( 'tagline' ), false );
		restore_current_blog();
	}

	private function option_on( int $blog_id, string $option ) {
		switch_to_blog( $blog_id );
		$value = get_option( $option, self::MISSING );
		restore_current_blog();

		return $value;
	}
}
