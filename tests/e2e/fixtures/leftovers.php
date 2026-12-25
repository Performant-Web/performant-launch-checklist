<?php
/**
 * Test-only: the leftover scan of QUALITY §3.1 for tests/e2e/org/lifecycle.spec.ts. Run with
 * `wp eval-file <this file>`, with the plugin inactive or uninstalled: it uses no plugin code.
 *
 * Prints a JSON list of what still carries our prefix, each as `<where>:<name>`: options and network
 * options, user and post meta keys, cron hooks on any site, Action Scheduler groups, tables, and an
 * uploads folder.
 *
 * @package Performant\LaunchChecklist
 */

// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.NamingConventions.PrefixAllGlobals -- a test-only scan.

global $wpdb;
$perflaunch_like  = '%' . $wpdb->esc_like( 'perflaunch' ) . '%';
$perflaunch_found = array();
$perflaunch_scan  = static function ( string $where, string $sql ) use ( $wpdb, &$perflaunch_found ) {
	foreach ( (array) $wpdb->get_col( $sql ) as $name ) {
		$perflaunch_found[] = $where . ':' . $name;
	}
};

$perflaunch_sites = is_multisite() ? get_sites(
	array(
		'fields' => 'ids',
		'number' => 0,
	)
) : array( get_current_blog_id() );
foreach ( $perflaunch_sites as $perflaunch_site ) {
	if ( is_multisite() ) {
		switch_to_blog( (int) $perflaunch_site );
	}
	$perflaunch_scan( 'option', $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s", $perflaunch_like ) );
	$perflaunch_scan( 'postmeta', $wpdb->prepare( "SELECT DISTINCT meta_key FROM {$wpdb->postmeta} WHERE meta_key LIKE %s", $perflaunch_like ) );
	wp_cache_delete( 'cron', 'options' );
	foreach ( (array) _get_cron_array() as $perflaunch_hooks ) {
		foreach ( array_keys( (array) $perflaunch_hooks ) as $perflaunch_hook ) {
			if ( false !== strpos( (string) $perflaunch_hook, 'perflaunch' ) ) {
				$perflaunch_found[] = 'cron:' . $perflaunch_hook;
			}
		}
	}
	// Tables named with this site's prefix: the database also holds other installs' (Plugin Check's `wp_pc_`).
	$perflaunch_scan( 'table', $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $wpdb->prefix . 'perflaunch' ) . '%' ) );
	$perflaunch_groups = $wpdb->prefix . 'actionscheduler_groups';
	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $perflaunch_groups ) ) ) ) {
		$perflaunch_scan( 'actionscheduler_group', $wpdb->prepare( "SELECT slug FROM {$perflaunch_groups} WHERE slug LIKE %s", $perflaunch_like ) );
	}
	if ( is_multisite() ) {
		restore_current_blog();
	}
}
if ( is_multisite() ) {
	$perflaunch_scan( 'sitemeta', $wpdb->prepare( "SELECT DISTINCT meta_key FROM {$wpdb->sitemeta} WHERE meta_key LIKE %s", $perflaunch_like ) );
}
$perflaunch_scan( 'usermeta', $wpdb->prepare( "SELECT DISTINCT meta_key FROM {$wpdb->usermeta} WHERE meta_key LIKE %s", $perflaunch_like ) );
foreach ( (array) glob( wp_upload_dir( null, false )['basedir'] . '/*perflaunch*' ) as $perflaunch_path ) {
	$perflaunch_found[] = 'uploads:' . basename( (string) $perflaunch_path );
}

$perflaunch_found = array_values( array_unique( $perflaunch_found ) );
sort( $perflaunch_found );
echo wp_json_encode( $perflaunch_found );
