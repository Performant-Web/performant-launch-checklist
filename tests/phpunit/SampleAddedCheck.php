<?php
/**
 * A test-only added check, so the §6 tests run with a check the built-ins do not have.
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist\Tests;

use Performant\LaunchChecklist\Check;
use Performant\LaunchChecklist\Environment;
use Performant\LaunchChecklist\Result;

/**
 * Reads one option and writes nothing, makes no request.
 */
class SampleAddedCheck implements Check {

	public function id(): string {
		return 'sample-added';
	}

	public function label(): string {
		return 'Sample added check';
	}

	public function run( Environment $env ): Result {
		unset( $env );
		return empty( get_option( 'blogname' ) ) ? Result::fix( 'The site title is empty.' ) : Result::pass();
	}
}
