<?php
/**
 * Check 5: WordPress's sample post and page are gone or edited (SPEC §7).
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist\Checks;

use Performant\LaunchChecklist\Check;
use Performant\LaunchChecklist\Environment;
use Performant\LaunchChecklist\Result;

/**
 * One query on posts: published, never modified since install, with core's default slugs.
 */
final class SampleContent implements Check {

	/**
	 * Check id.
	 */
	public function id(): string {
		return 'sample-content';
	}

	/**
	 * Check label.
	 */
	public function label(): string {
		return __( 'Sample content', 'performant-launch-checklist' );
	}

	/**
	 * Look for untouched sample content.
	 *
	 * @param Environment $env The environment.
	 */
	public function run( Environment $env ): Result {
		unset( $env );
		$rows = $this->untouched();

		if ( array() === $rows ) {
			return Result::pass();
		}

		$titles = array_map(
			static fn( object $row ): string => '' !== $row->post_title ? $row->post_title : $row->post_name,
			$rows
		);
		// Built from the row: get_edit_post_link() would query again (SPEC §10: one query).
		$link = admin_url( 'post.php?post=' . (int) $rows[0]->ID . '&action=edit' );

		return Result::fix(
			sprintf(
				/* translators: %s: comma-separated titles of the sample posts or pages. */
				__( 'WordPress\'s sample content is still published: %s.', 'performant-launch-checklist' ),
				implode( ', ', $titles )
			),
			$link,
			__( 'Edit it', 'performant-launch-checklist' )
		);
	}

	/**
	 * Published sample post and page that were never edited, oldest ID first.
	 *
	 * @return object{ID: string, post_title: string, post_name: string}[]
	 */
	private function untouched(): array {
		global $wpdb;

		// Core's own strings (wp_install_defaults), so the text domain is core's.
		// phpcs:disable WordPress.WP.I18n.LowLevelTranslationFunction, WordPress.WP.I18n.MissingArgDomain, WordPress.WP.I18n.NonSingularStringLiteralText
		$post_slugs = array( 'hello-world', sanitize_title( translate_with_gettext_context( 'hello-world', 'Default post slug' ) ) );
		$page_slugs = array( 'sample-page', sanitize_title( translate( 'sample-page' ) ) );
		// phpcs:enable

		$post_slugs = array_values( array_unique( $post_slugs ) );
		$page_slugs = array_values( array_unique( $page_slugs ) );

		$post_in = implode( ',', array_fill( 0, count( $post_slugs ), '%s' ) );
		$page_in = implode( ',', array_fill( 0, count( $page_slugs ), '%s' ) );

		// phpcs:disable WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT ID, post_title, post_name FROM {$wpdb->posts}
				WHERE post_status = 'publish' AND post_modified_gmt = post_date_gmt
				AND ( ( post_type = 'post' AND post_name IN ( $post_in ) )
				OR ( post_type = 'page' AND post_name IN ( $page_in ) ) )
				ORDER BY ID ASC",
				array_merge( $post_slugs, $page_slugs )
			)
		);
		// phpcs:enable

		return is_array( $rows ) ? $rows : array();
	}
}
