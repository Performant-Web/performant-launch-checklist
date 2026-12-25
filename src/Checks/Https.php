<?php
/**
 * Check 2: the site address uses https (SPEC §7).
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist\Checks;

use Performant\LaunchChecklist\Check;
use Performant\LaunchChecklist\Environment;
use Performant\LaunchChecklist\Result;

/**
 * Looks at the scheme of home_url().
 */
final class Https implements Check {

	/**
	 * Check id.
	 */
	public function id(): string {
		return 'https';
	}

	/**
	 * Check label.
	 */
	public function label(): string {
		return __( 'Site address', 'performant-launch-checklist' );
	}

	/**
	 * Look at the scheme of the site address.
	 *
	 * @param Environment $env The environment.
	 */
	public function run( Environment $env ): Result {
		if ( 'http' !== wp_parse_url( home_url(), PHP_URL_SCHEME ) ) {
			return Result::pass();
		}

		$cause = __( 'Your site address starts with http://, not https://.', 'performant-launch-checklist' );

		if ( $env->expects( $this->id() ) ) {
			return Result::expected( $cause );
		}

		return Result::fix(
			$cause,
			admin_url( 'options-general.php' ),
			__( 'Settings → General', 'performant-launch-checklist' )
		);
	}
}
