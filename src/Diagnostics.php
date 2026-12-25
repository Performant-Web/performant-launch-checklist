<?php
/**
 * The Copy diagnostics text (SPEC §7, CORE C8).
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist;

/**
 * Builds plain text for a support request. Nothing personal: no email address, no option
 * values, no full web address (SPEC §13).
 */
final class Diagnostics {

	/**
	 * Ids of the ten checks we ship; only these may share their cause.
	 */
	private const CORE_IDS = array( 'noindex', 'https', 'tagline', 'site-icon', 'sample-content', 'admin-email', 'permalinks', 'default-category', 'debug-display', 'maintenance' );

	/**
	 * Check ids whose cause is never included: it holds an email address.
	 */
	private const CAUSE_WITHHELD = array( 'admin-email' );

	/**
	 * The block.
	 *
	 * @param Environment           $env     The environment.
	 * @param array<string, Result> $results Results by id, in Registry order.
	 */
	public function build( Environment $env, array $results ): string {
		global $wpdb;

		$server = isset( $_SERVER['SERVER_SOFTWARE'] ) ? sanitize_text_field( wp_unslash( (string) $_SERVER['SERVER_SOFTWARE'] ) ) : '';
		$lines  = array(
			'Plugin: Performant Launch Checklist ' . ( defined( 'PERFLAUNCH_VERSION' ) ? PERFLAUNCH_VERSION : '' ),
			'WordPress: ' . get_bloginfo( 'version' ),
			'PHP: ' . PHP_VERSION,
			'Database: ' . $wpdb->db_server_info(),
			'Web server: ' . ( '' !== $server ? $server : 'unknown' ),
			'Multisite: ' . ( is_multisite() ? 'yes' : 'no' ),
			'Environment: ' . $env->type() . ( $env->is_set() ? '' : ' (not set)' ),
			'Site: ' . $this->site(),
			'Theme: ' . $this->theme(),
			'Active plugins:',
		);

		foreach ( $this->plugins() as $plugin ) {
			$lines[] = '- ' . $plugin;
		}

		$ignored = ( new Ignored() )->all();
		$lines[] = 'Ignored: ' . ( array() === $ignored ? 'none' : implode( ', ', $ignored ) );
		$lines[] = 'Checks:';
		foreach ( $results as $id => $result ) {
			$line = '- ' . $id . ': ' . $result->state();
			if ( '' !== $result->cause() && ! in_array( $id, self::CAUSE_WITHHELD, true ) && $this->is_core_check( $id ) ) {
				$line .= ' — ' . $result->cause();
			}
			$lines[] = $line;
		}

		return implode( "\n", $lines );
	}

	/**
	 * Scheme and host of the home address, nothing more.
	 */
	private function site(): string {
		$parts = wp_parse_url( home_url() );

		return ( $parts['scheme'] ?? '' ) . '://' . ( $parts['host'] ?? '' );
	}

	/**
	 * Active theme name and version.
	 */
	private function theme(): string {
		$theme = wp_get_theme();

		return trim( $theme->get( 'Name' ) . ' ' . $theme->get( 'Version' ) );
	}

	/**
	 * "Name version" for every active plugin, network-active ones included.
	 *
	 * @return string[]
	 */
	private function plugins(): array {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$active = (array) get_option( 'active_plugins', array() );
		if ( is_multisite() ) {
			$active = array_merge( $active, array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) );
		}

		$all  = get_plugins();
		$list = array();
		foreach ( array_unique( $active ) as $file ) {
			if ( isset( $all[ $file ] ) ) {
				$list[] = trim( $all[ $file ]['Name'] . ' ' . $all[ $file ]['Version'] );
			}
		}
		sort( $list );

		return $list;
	}

	/**
	 * Whether the id is one of ours. A check added by the perflaunch_checks filter may carry
	 * anything in its cause, so only its id and state are shared.
	 *
	 * @param string $id Check id.
	 */
	private function is_core_check( string $id ): bool {
		return in_array( $id, self::CORE_IDS, true );
	}
}
