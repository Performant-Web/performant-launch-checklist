<?php
/**
 * Default category check.
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist\Tests\Checks;

use Performant\LaunchChecklist\Checks\DefaultCategory;
use Performant\LaunchChecklist\Result;
use Performant\LaunchChecklist\Tests\Lab\LaunchSite;
use WP_UnitTestCase;

/**
 * Covers Checks\DefaultCategory.
 */
class DefaultCategoryTest extends WP_UnitTestCase {

	/**
	 * Undo the locale lab.
	 */
	public function tear_down(): void {
		LaunchSite::reset();
		parent::tear_down();
	}

	/**
	 * Run the check.
	 */
	private function run_check(): Result {
		return ( new DefaultCategory() )->run( LaunchSite::env( 'production' ) );
	}

	/**
	 * Leave only the default category, with a name and slug.
	 *
	 * @param string $name Name.
	 * @param string $slug Slug.
	 */
	private function only_default( string $name, string $slug ): void {
		$default = (int) get_option( 'default_category' );
		foreach ( get_terms(
			array(
				'taxonomy'   => 'category',
				'hide_empty' => false,
				'exclude'    => array( $default ),
				'fields'     => 'ids',
			)
		) as $id ) {
			wp_delete_term( $id, 'category' );
		}
		wp_update_term(
			$default,
			'category',
			array(
				'name' => $name,
				'slug' => $slug,
			)
		);
	}

	/**
	 * Only Uncategorized is a fix.
	 */
	public function test_only_uncategorized_is_fix(): void {
		$this->only_default( 'Uncategorized', 'uncategorized' );
		$this->assertSame( Result::FIX, $this->run_check()->state() );
	}

	/**
	 * A second category passes.
	 */
	public function test_second_category_passes(): void {
		$this->only_default( 'Uncategorized', 'uncategorized' );
		self::factory()->category->create( array( 'name' => 'News' ) );
		$this->assertSame( Result::PASS, $this->run_check()->state() );
	}

	/**
	 * A renamed default passes.
	 */
	public function test_renamed_default_passes(): void {
		$this->only_default( 'News', 'news' );
		$this->assertSame( Result::PASS, $this->run_check()->state() );
	}

	/**
	 * The default category of a fresh install has the slug the check computes from core's own string.
	 *
	 * Core's wp_install_defaults() builds the slug with sanitize_title( _x( 'Uncategorized', 'Default category slug' ) );
	 * this pins the check to that call, so a change in core shows up here, not as a missed or false warning.
	 */
	public function test_fresh_install_default_slug_matches_the_check(): void {
		$term = get_term( (int) get_option( 'default_category' ), 'category' );
		$this->assertInstanceOf( \WP_Term::class, $term );
		// phpcs:ignore WordPress.WP.I18n.MissingArgDomain, WordPress.WP.I18n.NoEmptyStrings -- core's own string, core's domain.
		$this->assertSame( sanitize_title( _x( 'Uncategorized', 'Default category slug' ) ), $term->slug );
	}

	/**
	 * A translated slug is still recognised.
	 */
	public function test_translated_slug_is_fix(): void {
		LaunchSite::locale( 'de_DE', array( 'Uncategorized' => 'Allgemein' ) );
		$this->only_default( 'Allgemein', 'allgemein' );
		$this->assertSame( Result::FIX, $this->run_check()->state() );
	}
}
