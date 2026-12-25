<?php
/**
 * Admin email check.
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist\Tests\Checks;

use Performant\LaunchChecklist\Checks\AdminEmail;
use Performant\LaunchChecklist\Result;
use Performant\LaunchChecklist\Tests\Lab\LaunchSite;
use WP_UnitTestCase;

/**
 * Covers Checks\AdminEmail.
 */
class AdminEmailTest extends WP_UnitTestCase {

	/**
	 * Addresses and the state each gets.
	 *
	 * @return array<string, array{string, string}>
	 */
	public static function emails(): array {
		return array(
			'example.com'    => array( 'admin@example.com', Result::FIX ),
			'noreply'        => array( 'noreply@client.com', Result::FIX ),
			'upper case'     => array( 'ADMIN@EXAMPLE.COM', Result::FIX ),
			'.test'          => array( 'dev@site.test', Result::FIX ),
			'do-not-reply'   => array( 'do-not-reply@client.com', Result::FIX ),
			'real address'   => array( 'owner@client.com', Result::PASS ),
			'lookalike host' => array( 'owner@myexample.com', Result::PASS ),
		);
	}

	/**
	 * Each address gets its state.
	 *
	 * @dataProvider emails
	 *
	 * @param string $email    Address.
	 * @param string $expected State.
	 */
	public function test_state( string $email, string $expected ): void {
		update_option( 'admin_email', $email );
		$result = ( new AdminEmail() )->run( LaunchSite::env( 'production' ) );
		$this->assertSame( $expected, $result->state() );
	}
}
