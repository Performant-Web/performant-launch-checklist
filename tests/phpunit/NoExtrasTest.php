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
use Performant\LaunchChecklist\Registry;
use WP_UnitTestCase;

/**
 * No notices, bar items, widgets, Site Health tests or cron from us; no outside links but the guide.
 */
class NoExtrasTest extends WP_UnitTestCase {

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

	public function test_no_callbacks_of_ours_on_nag_hooks_or_cron() {
		global $wp_filter;
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );

		$hooks = array( 'admin_notices', 'all_admin_notices', 'network_admin_notices', 'admin_bar_menu', 'wp_dashboard_setup', 'site_status_tests' );
		foreach ( array_keys( $wp_filter ) as $name ) {
			if ( str_starts_with( (string) $name, 'perflaunch_' ) || in_array( $name, $hooks, true ) || str_contains( (string) $name, 'cron' ) ) {
				$hooks[] = $name;
			}
		}

		foreach ( array_unique( $hooks ) as $name ) {
			if ( str_starts_with( $name, 'perflaunch_' ) || ! isset( $wp_filter[ $name ] ) ) {
				continue;
			}
			foreach ( $wp_filter[ $name ]->callbacks as $callbacks ) {
				foreach ( $callbacks as $entry ) {
					$this->assertFalse( $this->is_ours( $entry['function'] ), "Our callback is on $name." );
				}
			}
		}
		$this->assertFalse( wp_next_scheduled( 'perflaunch_cron' ) );
	}

	public function test_screen_links_only_to_the_site_and_performantweb() {
		$env     = new Environment( 'production' );
		$results = ( new Registry() )->run( $env, new Ignored() );
		ob_start();
		( new Screen() )->print_page( $env, $results );
		$html = (string) ob_get_clean();

		preg_match_all( '/href="([^"]+)"/', $html, $m );
		$this->assertNotEmpty( $m[1] );
		foreach ( $m[1] as $href ) {
			$url     = html_entity_decode( $href );
			$host    = wp_parse_url( $url, PHP_URL_HOST );
			$support = 'https://wordpress.org/support/plugin/performant-launch-checklist/' === $url;
			$this->assertTrue(
				null === $host || wp_parse_url( home_url(), PHP_URL_HOST ) === $host || 'performantweb.com' === $host || $support,
				"Off-site link: $href"
			);
		}
	}
}
