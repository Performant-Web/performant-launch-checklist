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
use Performant\LaunchChecklist\Result;
use Performant\LaunchChecklist\Tests\FakeCheck;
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

	/**
	 * Offer one added check through perflaunch_checks.
	 *
	 * @param string $id     Check id.
	 * @param string $label  Check name.
	 * @param Result $result The answer.
	 */
	private function add_check( string $id, string $label, Result $result ): void {
		add_filter(
			'perflaunch_checks',
			static fn( $checks ) => array_merge( $checks, array( new FakeCheck( $id, $result, $label ) ) )
		);
	}

	/**
	 * The table row printed for a check name.
	 *
	 * @param string $html  The page.
	 * @param string $label The check name as the page prints it.
	 */
	private function row_for( string $html, string $label ): string {
		preg_match( '/<tr><td>' . preg_quote( esc_html( $label ), '/' ) . '<\/td>.*?<\/tr>/s', $html, $m );
		return $m[0] ?? '';
	}

	public function test_added_check_row_has_its_name_state_cause_link_and_ignore_form() {
		$this->add_check( 'added-check', 'Added check', Result::fix( 'The thing is off.', admin_url( 'options-general.php' ), 'Settings' ) );
		$row = $this->row_for( $this->render( new Environment( 'production' ) ), 'Added check' );

		$this->assertStringContainsString( '<td>Fix</td>', $row );
		$this->assertStringContainsString( 'The thing is off.', $row );
		$this->assertStringContainsString( 'href="' . esc_url( admin_url( 'options-general.php' ) ) . '"', $row );
		$this->assertStringContainsString( '>Settings</a>', $row );
		$this->assertStringContainsString( 'name="check" value="added-check"', $row );
		$this->assertStringContainsString( 'Ignore this one', $row );
	}

	public function test_added_check_link_off_the_site_is_not_printed_but_the_cause_is() {
		$this->add_check( 'added-check', 'Added check', Result::fix( 'The thing is off.', 'https://example.com/x', 'Elsewhere' ) );
		$row = $this->row_for( $this->render( new Environment( 'production' ) ), 'Added check' );

		$this->assertStringContainsString( 'The thing is off.', $row );
		$this->assertStringContainsString( '<td>Fix</td>', $row );
		$this->assertStringNotContainsString( 'example.com', $row );
		$this->assertStringNotContainsString( 'Elsewhere', $row );
	}

	public function test_added_check_name_and_cause_are_escaped() {
		$this->add_check( 'added-check', '<script>alert(1)</script>', Result::fix( '<b>cause</b>' ) );
		$html = $this->render( new Environment( 'production' ) );

		$this->assertStringNotContainsString( '<script>alert(1)', $html );
		$this->assertStringNotContainsString( '<b>cause</b>', $html );
		$row = $this->row_for( $html, '<script>alert(1)</script>' );
		$this->assertStringContainsString( '&lt;b&gt;cause&lt;/b&gt;', $row );
	}

	public function test_added_check_row_has_no_learn_more_link_but_built_in_rows_do() {
		$this->add_check( 'added-check', 'Added check', Result::fix( 'The thing is off.' ) );
		$html = $this->render( new Environment( 'production' ) );

		$this->assertStringNotContainsString( 'Learn more', $this->row_for( $html, 'Added check' ) );
		$this->assertStringContainsString( 'https://performantweb.com/guides/launch-checklist/#noindex', $html );
	}

	public function test_prints_a_row_per_check_with_fixes_first() {
		update_option( 'blogdescription', 'Just another WordPress site' );
		$html = $this->render( new Environment( 'production' ) );

		$this->assertSame( 11, substr_count( $html, '<tr><td>' ) );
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
