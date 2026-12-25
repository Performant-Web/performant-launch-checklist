<?php
/**
 * Covers one failing check.
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist\Tests;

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

	public function test_a_throwing_check_gives_error_and_the_ten_still_have_results() {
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
		$this->assertCount( 11, $results );
		$this->assertArrayHasKey( 'maintenance', $results );
	}
}
