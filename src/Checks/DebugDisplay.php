<?php
/**
 * Check 9: error messages are not shown to visitors (SPEC §7).
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist\Checks;

use Performant\LaunchChecklist\Check;
use Performant\LaunchChecklist\Environment;
use Performant\LaunchChecklist\Result;

/**
 * Debug on with display not switched off. Unset display counts as on, as in core.
 */
final class DebugDisplay implements Check {

	/**
	 * Check id.
	 */
	public function id(): string {
		return 'debug-display';
	}

	/**
	 * Check label.
	 */
	public function label(): string {
		return __( 'Error display', 'performant-launch-checklist' );
	}

	/**
	 * Look at the debug constants.
	 *
	 * @param Environment $env The environment.
	 */
	public function run( Environment $env ): Result {
		if ( ! $env->debug() || ! $env->debug_display() ) {
			return Result::pass();
		}

		$cause = __( "Error messages are shown to visitors. In wp-config.php, set define( 'WP_DEBUG_DISPLAY', false );", 'performant-launch-checklist' );

		if ( $env->expects( $this->id() ) ) {
			return Result::expected( $cause );
		}

		return Result::fix( $cause );
	}
}
