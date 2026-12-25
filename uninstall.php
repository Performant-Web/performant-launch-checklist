<?php
/**
 * Uninstall: removes what the plugin stored (SPEC §14). The list lives in Lifecycle::OPTIONS. Each
 * site's own "keep data" choice is read there, so nothing is passed from here.
 *
 * @package Performant\LaunchChecklist
 */

// This file must parse on old PHP, as the bootstrap does: no PHP 8 syntax here.

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// The plugin is not booted here, so the autoloader is not registered: load the one class directly.
require_once __DIR__ . '/src/Lifecycle.php';

Performant\LaunchChecklist\Lifecycle::uninstall();
