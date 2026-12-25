<?php
/**
 * Covers Admin\Screen.
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist\Tests\Admin;

use Performant\LaunchChecklist\Admin\Screen;
use Performant\LaunchChecklist\Environment;
use Performant\LaunchChecklist\Ignored;
use Performant\LaunchChecklist\Registry;
use WP_UnitTestCase;

/**
 * The rendered screen.
 */
class ScreenTest extends WP_UnitTestCase {

	/**
	 * Render with the given environment.
	 *
	 * @param Environment $env Environment.
	 */
	private function render( Environment $env ): string {
		$results = ( new Registry() )->run( $env, new Ignored() );
		ob_start();
		( new Screen() )->print_page( $env, $results );
		return (string) ob_get_clean();
	}

	public function test_prints_ten_rows_with_fixes_first() {
		update_option( 'blogdescription', 'Just another WordPress site' );
		$html = $this->render( new Environment( 'production' ) );

		$this->assertSame( 10, substr_count( $html, '<tr><td>' ) );
		$this->assertStringContainsString( 'thing', $html );
		$first = strpos( $html, '<tr><td>' );
		$this->assertSame( '<td>Fix</td>', substr( $html, strpos( $html, '</td>', $first ) + 5, 12 ) );
	}

	public function test_admin_email_is_escaped() {
		// update_option() would sanitise the address away; the screen must cope with what is stored.
		add_filter( 'pre_option_admin_email', static fn() => '<b>x</b>@example.com' );
		$html = $this->render( new Environment( 'production' ) );

		$this->assertStringNotContainsString( '<b>x</b>', $html );
		$this->assertStringContainsString( '&lt;b&gt;x&lt;/b&gt;@example.com', $html );
	}

	public function test_keep_data_box_is_unticked_by_default_and_posts_with_a_nonce() {
		$html = $this->render( new Environment( 'production' ) );

		$this->assertStringContainsString( 'Keep the ignore list when this plugin is deleted', $html );
		$this->assertStringContainsString( 'name="action" value="perflaunch_keep_data"', $html );
		$this->assertStringContainsString( 'name="_wpnonce"', $html );
		$this->assertStringNotContainsString( "checked='checked'", $html );
	}

	public function test_keep_data_box_is_ticked_when_chosen() {
		update_option( 'perflaunch_keep_data', '1', false );
		$html = $this->render( new Environment( 'production' ) );

		$this->assertStringContainsString( 'name="perflaunch_keep_data" value="1" checked=\'checked\'', $html );
	}

	public function test_unset_environment_counts_as_production() {
		$html = $this->render( new Environment( 'production', false, true, false ) );
		$this->assertStringContainsString( 'this counts as production', $html );
	}

	public function test_set_environment_is_named() {
		$html = $this->render( new Environment( 'staging' ) );
		$this->assertStringContainsString( 'WordPress reports this site as: staging.', $html );
	}

	public function test_prints_one_readonly_textarea_and_the_support_link() {
		$html = $this->render( new Environment( 'production' ) );

		$this->assertSame( 1, substr_count( $html, '<textarea' ) );
		$this->assertMatchesRegularExpression( '/<textarea[^>]* readonly[^>]*>Plugin: Performant Launch Checklist/', $html );
		$this->assertStringContainsString( 'href="https://wordpress.org/support/plugin/performant-launch-checklist/"', $html );
	}
}
