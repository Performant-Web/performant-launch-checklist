<?php
/**
 * Test-only added check for tests/e2e/custom-check.spec.ts (SPEC §8 flow 8).
 *
 * The spec copies this file into the tests site's wp-content/mu-plugins and removes it afterwards.
 * The check is declared inside the perflaunch_checks filter, not at load time: mu-plugins load
 * before our plugin's autoloader, so the Check interface may not exist yet when this file runs.
 *
 * While the option perflaunch_e2e_extra is 'fix' the check answers fix, with a link to the
 * General settings screen; otherwise it passes.
 *
 * @package Performant\LaunchChecklist
 */

add_filter(
	'perflaunch_checks',
	static function ( $checks ) {
		if ( ! is_array( $checks ) ) {
			return $checks;
		}
		$checks[] = new class() implements \Performant\LaunchChecklist\Check {
			public function id(): string {
				return 'e2e-extra';
			}

			public function label(): string {
				return 'E2E extra check';
			}

			public function run( \Performant\LaunchChecklist\Environment $env ): \Performant\LaunchChecklist\Result {
				if ( 'fix' !== get_option( 'perflaunch_e2e_extra' ) ) {
					return \Performant\LaunchChecklist\Result::pass();
				}
				return \Performant\LaunchChecklist\Result::fix(
					'Set the e2e extra option to something other than fix.',
					admin_url( 'options-general.php' ),
					'General settings'
				);
			}
		};
		return $checks;
	}
);
