<?php
/**
 * Covers Diagnostics.
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist\Tests;

use Performant\LaunchChecklist\Diagnostics;
use Performant\LaunchChecklist\Environment;
use Performant\LaunchChecklist\Ignored;
use Performant\LaunchChecklist\Registry;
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
		update_option( 'admin_email', 'owner@client.com' );
		$text = $this->build();

		$this->assertStringNotContainsString( 'owner@client.com', $text );
		$this->assertStringNotContainsString( '@', $text );
		$this->assertStringContainsString( '- admin-email: ', $text );
	}

	public function test_site_is_scheme_and_host_only() {
		update_option( 'home', 'https://example.org/sub/dir' );
		$text = $this->build();

		$this->assertStringContainsString( 'Site: https://example.org' . "\n", $text );
		$this->assertStringNotContainsString( '/sub/dir', $text );
	}

	public function test_checks_section_lists_ten_in_registry_order() {
		$text = $this->build();
		$tail = substr( $text, strpos( $text, "Checks:\n" ) + 8 );
		$rows = explode( "\n", $tail );

		$this->assertCount( 10, $rows );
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

		$this->assertStringContainsString( '- Performant Launch Checklist', $text );
		$this->assertStringNotContainsString( 'Secret Shop Name', $text );
		update_option( 'siteurl', 'http://example.org/wp-private' );
		$this->assertStringNotContainsString( 'wp-private', $this->build() );
	}
}
