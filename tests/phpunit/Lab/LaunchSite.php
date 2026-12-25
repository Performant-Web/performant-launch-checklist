<?php
/**
 * The lab: sets up a site state for one check test (SPEC §12).
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist\Tests\Lab;

use Performant\LaunchChecklist\Environment;

/**
 * Static helpers for check tests.
 */
final class LaunchSite {

	/**
	 * An Environment for a test.
	 *
	 * @param string $type          Environment type.
	 * @param bool   $debug         WP_DEBUG.
	 * @param bool   $debug_display WP_DEBUG_DISPLAY.
	 */
	public static function env( string $type, bool $debug = false, bool $debug_display = true ): Environment {
		return new Environment( $type, $debug, $debug_display );
	}

	/**
	 * Translate core strings, for tagline and category tests in another language.
	 *
	 * @param string                $locale       Locale to switch to.
	 * @param array<string, string> $translations Original text => translation.
	 */
	public static function locale( string $locale, array $translations ): void {
		switch_to_locale( $locale );
		$map = static fn( $translation, $text ) => $translations[ $text ] ?? $translation;
		add_filter( 'gettext', $map, 10, 2 );
		add_filter(
			'gettext_with_context',
			static fn( $translation, $text ) => $map( $translation, $text ),
			10,
			2
		);
	}

	/**
	 * Undo locale() so the next test starts clean.
	 */
	public static function reset(): void {
		remove_all_filters( 'gettext' );
		remove_all_filters( 'gettext_with_context' );
		restore_previous_locale();
	}
}
