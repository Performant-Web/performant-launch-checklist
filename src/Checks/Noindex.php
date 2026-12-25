<?php
/**
 * Check 1: search engines are asked not to index the site (SPEC §7).
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist\Checks;

use Performant\LaunchChecklist\Check;
use Performant\LaunchChecklist\Environment;
use Performant\LaunchChecklist\Result;

/**
 * Reads WordPress's own setting only.
 */
final class Noindex implements Check {

	/**
	 * Check id.
	 */
	public function id(): string {
		return 'noindex';
	}

	/**
	 * Check label.
	 */
	public function label(): string {
		return __( 'Search engines', 'performant-launch-checklist' );
	}

	/**
	 * Look at "Discourage search engines".
	 *
	 * @param Environment $env The environment.
	 */
	public function run( Environment $env ): Result {
		if ( '0' !== (string) get_option( 'blog_public' ) ) {
			return Result::pass();
		}

		if ( $env->expects( $this->id() ) ) {
			return Result::expected( $this->expected_text( $env->type() ) );
		}

		return Result::fix(
			__( 'Search engines are asked not to index this site.', 'performant-launch-checklist' ) . ' '
			. __( "This reads WordPress's setting only; an SEO plugin's own noindex is not seen.", 'performant-launch-checklist' ),
			admin_url( 'options-reading.php' ),
			__( 'Settings → Reading', 'performant-launch-checklist' )
		);
	}

	/**
	 * The "Expected on a … site" line for an environment type.
	 *
	 * @param string $type Environment type.
	 */
	private function expected_text( string $type ): string {
		switch ( $type ) {
			case 'local':
				return __( 'Expected on a local site', 'performant-launch-checklist' );
			case 'development':
				return __( 'Expected on a development site', 'performant-launch-checklist' );
			default:
				return __( 'Expected on a staging site', 'performant-launch-checklist' );
		}
	}
}
