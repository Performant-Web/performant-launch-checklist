<?php
/**
 * Covers Registry.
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
 * Registry order, filters and the ignore layer.
 */
class RegistryTest extends WP_UnitTestCase {

	private const IDS = array( 'noindex', 'https', 'tagline', 'site-icon', 'sample-content', 'admin-email', 'permalinks', 'default-category', 'debug-display', 'maintenance' );

	public function test_the_ten_ids_come_in_spec_order() {
		$this->assertSame( self::IDS, ( new Registry() )->ids() );
	}

	public function test_the_filter_can_add_and_remove_a_check() {
		add_filter(
			'perflaunch_checks',
			static function ( array $checks ): array {
				array_shift( $checks );
				$checks[] = new FakeCheck( 'extra', Result::pass() );
				$checks[] = new FakeCheck( 'extra', Result::pass() );
				$checks[] = 'junk';
				return $checks;
			}
		);

		$ids = ( new Registry() )->ids();

		$this->assertSame( 'https', $ids[0] );
		$this->assertSame( 'extra', end( $ids ) );
		$this->assertSame( 10, count( $ids ) );
	}

	public function test_an_ignored_fix_comes_back_as_ignored() {
		update_option( 'blogdescription', 'Just another WordPress site' );
		$ignored = new Ignored();
		$ignored->add( 'tagline', self::IDS );

		$results = ( new Registry() )->run( new Environment( 'production' ), $ignored );

		$this->assertSame( Result::IGNORED, $results['tagline']->state() );
		$this->assertSame( self::IDS, array_keys( $results ) );
	}

	public function test_a_filter_returning_a_non_result_is_ignored() {
		add_filter( 'perflaunch_result', static fn() => 'nope' );

		$results = ( new Registry() )->run( new Environment( 'production' ), new Ignored() );

		$this->assertInstanceOf( Result::class, $results['tagline'] );
	}
}
