<?php
/**
 * Covers SPEC §6.3, §6.4, §6.7: nothing outside our own screen.
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist\Tests;

use Performant\LaunchChecklist\Admin\Screen;
use Performant\LaunchChecklist\Environment;
use Performant\LaunchChecklist\Ignored;
use Performant\LaunchChecklist\Plugin;
use Performant\LaunchChecklist\Registry;
use Performant\LaunchChecklist\Result;
use WP_UnitTestCase;

/**
 * No notices, bar items, widgets, Site Health tests or cron from us; no outside links but the guide.
 */
class NoExtrasTest extends WP_UnitTestCase {

	/**
	 * Hooks that show an admin notice, bar item, widget or Site Health test.
	 */
	private const NAG_HOOKS = array( 'all_admin_notices', 'network_admin_notices', 'admin_bar_menu', 'wp_dashboard_setup', 'site_status_tests' );

	/**
	 * Hooks that run on a front-end page.
	 */
	private const FRONT_HOOKS = array( 'wp_enqueue_scripts', 'wp_head', 'wp_footer' );

	/**
	 * Whether a callback belongs to us.
	 *
	 * @param mixed $callback A hook callback.
	 */
	private function is_ours( $callback ): bool {
		if ( is_array( $callback ) ) {
			$class = is_object( $callback[0] ) ? get_class( $callback[0] ) : (string) $callback[0];
			return str_starts_with( $class, 'Performant\\LaunchChecklist' );
		}
		if ( $callback instanceof \Closure ) {
			$file = ( new \ReflectionFunction( $callback ) )->getFileName();
			return false !== $file && str_starts_with( $file, PERFLAUNCH_DIR . '/src' );
		}
		return is_string( $callback ) && str_starts_with( $callback, 'Performant\\LaunchChecklist' );
	}

	/**
	 * Assert that none of the named hooks, nor any cron hook, has a callback of ours.
	 *
	 * @param string[] $names Hook names to check, besides any cron hook.
	 */
	private function assert_no_callbacks_of_ours_on( array $names ): void {
		global $wp_filter;

		foreach ( array_keys( $wp_filter ) as $name ) {
			if ( str_contains( (string) $name, 'cron' ) ) {
				$names[] = (string) $name;
			}
		}

		foreach ( array_unique( $names ) as $name ) {
			if ( str_starts_with( $name, 'perflaunch_' ) || ! isset( $wp_filter[ $name ] ) ) {
				continue;
			}
			foreach ( $wp_filter[ $name ]->callbacks as $callbacks ) {
				foreach ( $callbacks as $entry ) {
					$this->assertFalse( $this->is_ours( $entry['function'] ), "Our callback is on $name." );
				}
			}
		}
	}

	public function test_no_callbacks_of_ours_on_nag_hooks_or_cron() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );

		$this->assert_no_callbacks_of_ours_on( self::NAG_HOOKS );
		$this->assertFalse( wp_next_scheduled( 'perflaunch_cron' ) );
	}

	public function test_one_admin_notices_callback_of_ours_and_only_after_load_index() {
		global $wp_filter;
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		remove_all_actions( 'admin_notices' );

		$count = function () use ( &$wp_filter ): int {
			$n = 0;
			foreach ( isset( $wp_filter['admin_notices'] ) ? $wp_filter['admin_notices']->callbacks : array() as $entries ) {
				foreach ( $entries as $entry ) {
					$n += $this->is_ours( $entry['function'] ) ? 1 : 0;
				}
			}
			return $n;
		};

		$this->assertSame( 0, $count() );
		do_action( 'load-index.php' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound,WordPress.NamingConventions.ValidHookName.UseUnderscores
		$this->assertSame( 1, $count() );
	}

	public function test_no_callbacks_of_ours_on_the_front_end() {
		wp_set_current_user( 0 );
		set_current_screen( 'front' );

		// Boot again as a front-end request would: Plugin::boot() runs once per process, so reset its guard.
		$booted = perflaunch_accessible( new \ReflectionProperty( Plugin::class, 'booted' ) );
		$booted->setValue( null, false );
		Plugin::boot();

		$this->assert_no_callbacks_of_ours_on( array_merge( self::NAG_HOOKS, self::FRONT_HOOKS, array( 'admin_notices' ) ) );
		$this->assertFalse( wp_next_scheduled( 'perflaunch_cron' ) );
	}

	public function test_screen_links_only_to_the_site_and_performantweb() {
		$this->assert_screen_links_stay_on_site();
	}

	public function test_screen_links_only_to_the_site_and_performantweb_with_an_off_site_added_check() {
		add_filter(
			'perflaunch_checks',
			static fn( $checks ) => array_merge( $checks, array( new FakeCheck( 'added-check', Result::fix( 'x', 'https://example.com/x', 'Elsewhere' ) ) ) )
		);

		$this->assert_screen_links_stay_on_site();
	}

	/**
	 * Render the screen and assert every link on it is ours, the guide or the support forum.
	 */
	private function assert_screen_links_stay_on_site(): void {
		$env     = new Environment( 'production' );
		$results = ( new Registry() )->run( $env, new Ignored() );
		ob_start();
		( new Screen() )->print_page( $env, $results );
		$html = (string) ob_get_clean();

		$guide_hosts = array( 'performantweb.com', 'www.performantweb.com' );
		preg_match_all( '/href="([^"]+)"/', $html, $m );
		$this->assertNotEmpty( $m[1] );
		foreach ( $m[1] as $href ) {
			$url     = html_entity_decode( $href );
			$host    = wp_parse_url( $url, PHP_URL_HOST );
			$guide   = in_array( $host, $guide_hosts, true ) && 'https' === wp_parse_url( $url, PHP_URL_SCHEME );
			$support = 'https://wordpress.org/support/plugin/performant-launch-checklist/' === $url;
			$this->assertTrue(
				null === $host || wp_parse_url( home_url(), PHP_URL_HOST ) === $host || $guide || $support,
				"Off-site link: $href"
			);
		}
	}
}
