<?php
/**
 * Covers one failing check.
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist\Tests;

use Performant\LaunchChecklist\Check;
use Performant\LaunchChecklist\Environment;
use Performant\LaunchChecklist\Ignored;
use Performant\LaunchChecklist\Registry;
use Performant\LaunchChecklist\Result;
use WP_UnitTestCase;

require_once __DIR__ . '/FakeCheck.php';

/**
 * One failure never hides the others.
 */
class ErrorIsolationTest extends WP_UnitTestCase {

	public function test_a_throwing_check_gives_error_and_the_built_ins_still_have_results() {
		add_filter(
			'perflaunch_checks',
			static function ( array $checks ): array {
				array_unshift( $checks, new FakeCheck( 'boom', null ) );
				return $checks;
			}
		);

		$results = ( new Registry() )->run( new Environment( 'production' ), new Ignored() );

		$this->assertSame( Result::ERROR, $results['boom']->state() );
		$this->assertSame( 'It broke.', $results['boom']->cause() );
		$this->assertCount( 12, $results );
		$this->assertArrayHasKey( 'maintenance', $results );
	}

	public function test_a_check_whose_run_returns_the_wrong_type_is_an_error_and_the_built_ins_still_have_results() {
		add_filter(
			'perflaunch_checks',
			static function ( array $checks ): array {
				array_unshift(
					$checks,
					new class() implements Check {
						public function id(): string {
							return 'wrong-type';
						}
						public function label(): string {
							return 'Wrong type';
						}
						public function run( Environment $env ): Result {
							return 'nope';
						}
					}
				);
				return $checks;
			}
		);

		$results = ( new Registry() )->run( new Environment( 'production' ), new Ignored() );

		$this->assertSame( Result::ERROR, $results['wrong-type']->state() );
		$this->assertNotSame( '', $results['wrong-type']->cause() );
		$this->assertCount( 12, $results );
		$this->assertArrayHasKey( 'maintenance', $results );
	}
}
