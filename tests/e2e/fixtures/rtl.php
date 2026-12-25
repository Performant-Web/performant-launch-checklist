<?php
/**
 * Test-only right-to-left switch for tests/e2e/org/admin-visual.spec.ts (QUALITY §8).
 *
 * The spec copies this file into the tests site's wp-content/mu-plugins for its second screenshot
 * and removes it afterwards. The dev stack has no right-to-left language installed, so the text
 * direction is forced here: is_rtl() and language_attributes() then print dir="rtl".
 *
 * @package Performant\LaunchChecklist
 */

add_action(
	'init',
	static function () {
		global $wp_locale;
		if ( $wp_locale instanceof WP_Locale ) {
			$wp_locale->text_direction = 'rtl';
		}
	},
	0
);
