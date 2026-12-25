<?php
/**
 * Check 8: the default category is not still "Uncategorized" (SPEC §7).
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist\Checks;

use Performant\LaunchChecklist\Check;
use Performant\LaunchChecklist\Environment;
use Performant\LaunchChecklist\Result;

/**
 * Fires only when the one category is the untouched default.
 */
final class DefaultCategory implements Check {

	/**
	 * Check id.
	 */
	public function id(): string {
		return 'default-category';
	}

	/**
	 * Check label.
	 */
	public function label(): string {
		return __( 'Default category', 'performant-launch-checklist' );
	}

	/**
	 * Look at the categories.
	 *
	 * @param Environment $env The environment.
	 */
	public function run( Environment $env ): Result {
		unset( $env );

		$count = wp_count_terms(
			array(
				'taxonomy'   => 'category',
				'hide_empty' => false,
			)
		);
		if ( ! is_numeric( $count ) || 1 !== (int) $count ) {
			return Result::pass();
		}

		$term = get_term( (int) get_option( 'default_category' ), 'category' );
		if ( ! $term instanceof \WP_Term ) {
			return Result::pass();
		}

		// Same call as wp_install_defaults(), so a translated install is recognised.
		// phpcs:ignore WordPress.WP.I18n.MissingArgDomain, WordPress.WP.I18n.NoEmptyStrings -- core's own string, core's domain.
		$translated = sanitize_title( _x( 'Uncategorized', 'Default category slug' ) );

		if ( ! in_array( $term->slug, array( 'uncategorized', $translated ), true ) ) {
			return Result::pass();
		}

		return Result::fix(
			__( 'Posts without a category are filed under "Uncategorized".', 'performant-launch-checklist' ),
			admin_url( 'edit-tags.php?taxonomy=category' ),
			__( 'Posts → Categories', 'performant-launch-checklist' )
		);
	}
}
