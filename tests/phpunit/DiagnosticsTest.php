<?php
/**
 * Covers Diagnostics.
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist\Tests;

use Performant\LaunchChecklist\Check;
use Performant\LaunchChecklist\Diagnostics;
use Performant\LaunchChecklist\Environment;
use Performant\LaunchChecklist\Ignored;
use Performant\LaunchChecklist\Registry;
use Performant\LaunchChecklist\Result;
use WP_UnitTestCase;

/**
 * The Copy diagnostics text.
 */
class DiagnosticsTest extends WP_UnitTestCase {

	/**
	 * Build the block for the current site.
	 */
	private function build(): string {
		$env = new Environment( 'production' );
		return ( new Diagnostics() )->build( $env, ( new Registry() )->run( $env, new Ignored() ) );
	}

	public function test_has_no_email_address() {
		// example.com is a placeholder domain, so admin-email is a fix and its cause would show the address.
		update_option( 'admin_email', 'admin@example.com' );
		$text = $this->build();

		$this->assertStringContainsString( '- admin-email: fix', $text );
		$this->assertStringNotContainsString( 'admin@example.com', $text );
		$this->assertStringNotContainsString( 'looks like a placeholder', $text );
		$this->assertStringNotContainsString( '@', $text );
	}

	public function test_filter_added_check_shares_only_id_and_state() {
		$filter = static function ( array $checks ): array {
			$checks[] = new class() implements Check {
				public function id(): string {
					return 'custom-check';
				}

				public function label(): string {
					return 'Custom check';
				}

				public function run( Environment $env ): Result {
					unset( $env );
					return Result::fix( 'secret@x.com is wrong' );
				}
			};
			return $checks;
		};
		add_filter( 'perflaunch_checks', $filter );
		$text = $this->build();
		remove_filter( 'perflaunch_checks', $filter );

		$this->assertStringContainsString( '- custom-check: fix', $text );
		$this->assertStringNotContainsString( 'secret@x.com', $text );
	}

	public function test_site_is_scheme_and_host_only() {
		update_option( 'home', 'https://example.org/sub/dir' );
		$text = $this->build();

		$this->assertStringContainsString( 'Site: https://example.org' . "\n", $text );
		$this->assertStringNotContainsString( '/sub/dir', $text );
	}

	public function test_checks_section_lists_every_check_in_registry_order() {
		$text = $this->build();
		$tail = substr( $text, strpos( $text, "Checks:\n" ) + 8 );
		$rows = explode( "\n", $tail );

		$this->assertCount( 11, $rows );
		$ids = array();
		foreach ( $rows as $row ) {
			$this->assertMatchesRegularExpression( '/^- [a-z-]+: [a-z_]+/', $row );
			$ids[] = explode( ':', substr( $row, 2 ) )[0];
		}
		$this->assertSame( ( new Registry() )->ids(), $ids );
	}

	public function test_ignored_line() {
		$this->assertStringContainsString( "Ignored: none\n", $this->build() );

		( new Ignored() )->add( 'tagline', ( new Registry() )->ids() );
		$this->assertStringContainsString( 'Ignored: tagline', $this->build() );
	}

	public function test_lists_plugin_and_no_option_values() {
		update_option( 'blogname', 'Secret Shop Name' );
		update_option( 'active_plugins', array( plugin_basename( PERFLAUNCH_FILE ) ) );
		$text = $this->build();

		$this->assertStringContainsString( 'Plugin: Performant Launch Checklist ' . PERFLAUNCH_VERSION . "\n", $text );
		$this->assertStringContainsString( '- Performant Launch Checklist', $text );
		$this->assertStringNotContainsString( 'Secret Shop Name', $text );
		update_option( 'siteurl', 'http://example.org/wp-private' );
		$this->assertStringNotContainsString( 'wp-private', $this->build() );
	}
}
