<?php
/**
 * Test-only fixture for tests/e2e/accuracy.spec.ts. tests/ never ships (.distignore).
 *
 * The spec copies this file into the tests site's wp-content/mu-plugins and removes it afterwards.
 * When wp-content/perflaunch-test-environment-type.txt exists, its text is the environment type this
 * site reports. The spec writes that file rather than rewriting wp-config.php: PHP's opcache can serve
 * an old wp-config.php to a web request for a few seconds after a rewrite, and WordPress 7.2 has no
 * filter for the type. A data file is read fresh, so the web request sees each change at once.
 *
 * @package Performant\LaunchChecklist
 */

$perflaunch_forced_type = WP_CONTENT_DIR . '/perflaunch-test-environment-type.txt';
if ( ! defined( 'WP_ENVIRONMENT_TYPE' ) && is_readable( $perflaunch_forced_type ) ) {
	define( 'WP_ENVIRONMENT_TYPE', trim( (string) file_get_contents( $perflaunch_forced_type ) ) );
}
