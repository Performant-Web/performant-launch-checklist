<?php
/**
 * Check 4: the site has an icon (SPEC §7).
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist\Checks;

use Performant\LaunchChecklist\Check;
use Performant\LaunchChecklist\Environment;
use Performant\LaunchChecklist\Result;

/**
 * Asks core whether a site icon is set.
 */
final class SiteIcon implements Check {

	/**
	 * Check id.
	 */
	public function id(): string {
		return 'site-icon';
	}

	/**
	 * Check label.
	 */
	public function label(): string {
		return __( 'Site icon', 'performant-launch-checklist' );
	}

	/**
	 * Look for a site icon.
	 *
	 * @param Environment $env The environment.
	 */
	public function run( Environment $env ): Result {
		unset( $env );

		if ( has_site_icon() ) {
			return Result::pass();
		}

		// SPEC §11: the link goes to whichever editor the theme has.
		if ( wp_is_block_theme() ) {
			$link  = admin_url( 'site-editor.php' );
			$label = __( 'Site Editor', 'performant-launch-checklist' );
		} else {
			$link  = admin_url( 'customize.php?autofocus[section]=title_tagline' );
			$label = __( 'Customizer', 'performant-launch-checklist' );
		}

		return Result::fix( __( 'The site has no icon (favicon).', 'performant-launch-checklist' ), $link, $label );
	}
}
