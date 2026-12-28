<?php
/**
 * Covers Registry.
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist\Tests;

use Performant\LaunchChecklist\Check;
use Performant\LaunchChecklist\Checks\Noindex;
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

	private const IDS = array( 'noindex', 'https', 'tagline', 'site-icon', 'sample-content', 'admin-email', 'permalinks', 'default-category', 'debug-display', 'maintenance', 'woo-coming-soon' );

	public function test_the_built_in_ids_come_in_spec_order() {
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
		$this->assertSame( 11, count( $ids ) );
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

	public function test_built_ins_come_first_in_spec_order_whatever_the_filter_order() {
		add_filter( 'perflaunch_checks', static fn( array $checks ): array => array_reverse( $checks ) );

		$ids = ( new Registry() )->ids();

		$this->assertSame( self::IDS, $ids );
	}

	public function test_added_checks_follow_the_built_ins_in_filter_order() {
		add_filter(
			'perflaunch_checks',
			static function ( array $checks ): array {
				array_unshift( $checks, new FakeCheck( 'zeta', Result::pass() ) );
				$checks[] = new FakeCheck( 'alpha', Result::pass() );
				return $checks;
			}
		);

		$ids = ( new Registry() )->ids();

		$this->assertCount( 13, $ids );
		$this->assertSame( array_merge( self::IDS, array( 'zeta', 'alpha' ) ), $ids );
	}

	public function test_an_added_check_with_a_built_in_id_is_dropped() {
		add_filter(
			'perflaunch_checks',
			static function ( array $checks ): array {
				array_unshift( $checks, new FakeCheck( 'noindex', Result::pass() ) );
				return $checks;
			}
		);

		$checks = ( new Registry() )->checks();

		$this->assertCount( 11, $checks );
		$this->assertInstanceOf( Noindex::class, $checks[0] );
	}

	public function test_of_two_added_checks_with_one_id_the_earlier_is_kept() {
		$first = new FakeCheck( 'extra', Result::pass() );
		add_filter(
			'perflaunch_checks',
			static function ( array $checks ) use ( $first ): array {
				$checks[] = $first;
				$checks[] = new FakeCheck( 'extra', Result::pass() );
				return $checks;
			}
		);

		$checks = ( new Registry() )->checks();

		$this->assertSame( $first, end( $checks ) );
	}

	public function test_entries_that_are_not_checks_are_dropped() {
		add_filter(
			'perflaunch_checks',
			static function ( array $checks ): array {
				$checks[] = 'junk';
				$checks[] = new class() {
					public function id(): string {
						return 'duck';
					}
					public function label(): string {
						return 'duck';
					}
					public function run( Environment $env ): Result {
						return Result::pass();
					}
				};
				return $checks;
			}
		);

		$this->assertSame( self::IDS, ( new Registry() )->ids() );
	}

	public function test_a_filter_that_returns_null_gives_the_built_ins() {
		add_filter( 'perflaunch_checks', static fn() => null );

		$this->assertSame( self::IDS, ( new Registry() )->ids() );
	}

	public function test_added_checks_with_an_id_that_cannot_be_stored_are_dropped() {
		add_filter(
			'perflaunch_checks',
			static function ( array $checks ): array {
				$checks[] = new FakeCheck( '', Result::pass() );
				$checks[] = new FakeCheck( 'Bad Id', Result::pass() );
				$checks[] = new class() implements Check {
					public function id(): string {
						throw new \RuntimeException( 'No id.' );
					}
					public function label(): string {
						return 'No id';
					}
					public function run( Environment $env ): Result {
						return Result::pass();
					}
				};
				return $checks;
			}
		);

		$results = ( new Registry() )->run( new Environment( 'production' ), new Ignored() );

		$this->assertSame( self::IDS, array_keys( $results ) );
	}
}
