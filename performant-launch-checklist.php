<?php
/**
 * Plugin Name:       Performant Launch Checklist
 * Description:       One screen of ten automatic checks before a site goes live: search engines, tagline, site icon, sample content, admin email and more. Pass or fix.
 * Version:           0.1.0
 * Requires at least: 6.8
 * Requires PHP:      8.0
 * Author:            Performant
 * Author URI:        https://performantweb.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       performant-launch-checklist
 *
 * @package Performant\LaunchChecklist
 */

// This file must parse on old PHP so the requirement check can run: no PHP 8 syntax here.

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'PERFLAUNCH_VERSION', '0.1.0' );
define( 'PERFLAUNCH_FILE', __FILE__ );
define( 'PERFLAUNCH_DIR', __DIR__ );

require_once __DIR__ . '/src/Requirements.php';

if ( ! Performant\LaunchChecklist\Requirements::are_met( PHP_VERSION, get_bloginfo( 'version' ) ) ) {
	// The message is translated at display time (translations can't load this early), on the Plugins screen only.
	add_action( 'admin_notices', array( 'Performant\\LaunchChecklist\\Requirements', 'render_notice' ) );
	return;
}

require_once __DIR__ . '/src/Autoloader.php';
Performant\LaunchChecklist\Autoloader::register( __DIR__ . '/src' );

register_activation_hook( __FILE__, array( Performant\LaunchChecklist\Lifecycle::class, 'activate' ) );
register_deactivation_hook( __FILE__, array( Performant\LaunchChecklist\Lifecycle::class, 'deactivate' ) );

add_action( 'plugins_loaded', array( Performant\LaunchChecklist\Plugin::class, 'boot' ) );
