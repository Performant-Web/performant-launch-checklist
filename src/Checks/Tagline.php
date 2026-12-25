<?php
/**
 * Check 3: the tagline is still WordPress's default (SPEC §7).
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist\Checks;

use Performant\LaunchChecklist\Check;
use Performant\LaunchChecklist\Environment;
use Performant\LaunchChecklist\Result;

/**
 * Compares the tagline with core's default text, never a copy of it (SPEC §9, "Defaults come from WordPress").
 */
final class Tagline implements Check {

	private const DEFAULT_EN = 'Just another WordPress site';

	/**
	 * Check id.
	 */
	public function id(): string {
		return 'tagline';
	}

	/**
	 * Check label.
	 */
	public function label(): string {
		return __( 'Tagline', 'performant-launch-checklist' );
	}

	/**
	 * Look at the tagline.
	 *
	 * @param Environment $env The environment.
	 */
	public function run( Environment $env ): Result {
		unset( $env );
		$tagline = trim( (string) get_option( 'blogdescription' ) );

		if ( '' === $tagline || ! in_array( $tagline, $this->defaults(), true ) ) {
			return Result::pass();
		}

		return Result::fix(
			__( 'The tagline is still WordPress\'s default, "Just another WordPress site".', 'performant-launch-checklist' ),
			admin_url( 'options-general.php' ),
			__( 'Settings → General', 'performant-launch-checklist' )
		);
	}

	/**
	 * The English default and core's translation of it in the site's language.
	 *
	 * @return string[]
	 */
	private function defaults(): array {
		// Core's own string, from core's translation files, so the text domain is core's.
		// phpcs:ignore WordPress.WP.I18n.LowLevelTranslationFunction, WordPress.WP.I18n.MissingArgDomain, WordPress.WP.I18n.NonSingularStringLiteralText
		return array( self::DEFAULT_EN, trim( translate( self::DEFAULT_EN ) ) );
	}
}
