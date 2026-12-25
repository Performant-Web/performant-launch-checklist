<?php
/**
 * Check 7: the site uses pretty permalinks (SPEC §7).
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist\Checks;

use Performant\LaunchChecklist\Check;
use Performant\LaunchChecklist\Environment;
use Performant\LaunchChecklist\Result;

/**
 * Looks for an empty permalink structure (plain links like ?p=123).
 */
final class Permalinks implements Check {

	/**
	 * Check id.
	 */
	public function id(): string {
		return 'permalinks';
	}

	/**
	 * Check label.
	 */
	public function label(): string {
		return __( 'Permalinks', 'performant-launch-checklist' );
	}

	/**
	 * Look at the permalink structure.
	 *
	 * @param Environment $env The environment.
	 */
	public function run( Environment $env ): Result {
		unset( $env );

		if ( '' !== (string) get_option( 'permalink_structure' ) ) {
			return Result::pass();
		}

		return Result::fix(
			__( 'Links use the plain form (?p=123), not readable addresses.', 'performant-launch-checklist' ),
			admin_url( 'options-permalink.php' ),
			__( 'Settings → Permalinks', 'performant-launch-checklist' )
		);
	}
}
