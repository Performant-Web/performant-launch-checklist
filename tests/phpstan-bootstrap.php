<?php
/**
 * Constants PHPStan can't see (defined by WordPress at runtime).
 *
 * @package Performant\LaunchChecklist
 */

namespace {
	define( 'WP_UNINSTALL_PLUGIN', 'performant-launch-checklist/performant-launch-checklist.php' );

	if ( ! class_exists( 'WP_CLI' ) ) {
		/** Minimal WP-CLI stub for PHPStan. */
		class WP_CLI {
			/** @param string $name Command. @param mixed $callable Handler. */
			public static function add_command( $name, $callable ) {}
			/** @param string $message Message. */
			public static function log( $message ) {}
			/** @param int $code Exit code. */
			public static function halt( $code ) {}
		}
	}
}

namespace WP_CLI\Utils {
	if ( ! function_exists( 'WP_CLI\Utils\format_items' ) ) {
		/**
		 * Stub.
		 *
		 * @param string       $format Format.
		 * @param array<mixed> $items  Items.
		 * @param string[]     $fields Fields.
		 */
		function format_items( $format, $items, $fields ) {}
	}
}
