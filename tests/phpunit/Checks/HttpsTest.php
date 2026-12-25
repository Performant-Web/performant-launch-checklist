<?php
/**
 * Https check.
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist\Tests\Checks;

use Performant\LaunchChecklist\Checks\Https;
use Performant\LaunchChecklist\Result;
use Performant\LaunchChecklist\Tests\Lab\LaunchSite;
use WP_UnitTestCase;

/**
 * Covers Checks\Https.
 */
class HttpsTest extends WP_UnitTestCase {

	/**
	 * Run the check with a home address.
	 *
	 * @param string $home Home URL.
	 * @param string $type Environment type.
	 */
	private function run_with( string $home, string $type ): Result {
		update_option( 'home', $home );
		return ( new Https() )->run( LaunchSite::env( $type ) );
	}

	/**
	 * Https passes.
	 */
	public function test_https_passes(): void {
		$this->assertSame( Result::PASS, $this->run_with( 'https://example.org', 'production' )->state() );
	}

	/**
	 * Http on production is a fix.
	 */
	public function test_http_on_production_is_fix(): void {
		$this->assertSame( Result::FIX, $this->run_with( 'http://example.org', 'production' )->state() );
	}

	/**
	 * Http on local is expected.
	 */
	public function test_http_on_local_is_expected(): void {
		$this->assertSame( Result::EXPECTED, $this->run_with( 'http://example.org', 'local' )->state() );
	}

	/**
	 * A subfolder home is still checked.
	 */
	public function test_subfolder_home_is_fix(): void {
		$this->assertSame( Result::FIX, $this->run_with( 'http://example.org/blog', 'production' )->state() );
	}
}
