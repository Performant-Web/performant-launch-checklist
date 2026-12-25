<?php
/**
 * Sample content check.
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist\Tests\Checks;

use Performant\LaunchChecklist\Checks\SampleContent;
use Performant\LaunchChecklist\Result;
use Performant\LaunchChecklist\Tests\Lab\LaunchSite;
use WP_UnitTestCase;

/**
 * Covers Checks\SampleContent.
 */
class SampleContentTest extends WP_UnitTestCase {

	/**
	 * Make an untouched sample post or page.
	 *
	 * @param string $type   post or page.
	 * @param string $slug   Slug.
	 * @param string $status Status.
	 */
	private function sample( string $type, string $slug, string $status = 'publish' ): int {
		$id = self::factory()->post->create(
			array(
				'post_type'   => $type,
				'post_name'   => $slug,
				'post_title'  => 'Sample ' . $slug,
				'post_status' => $status,
			)
		);
		$this->set_modified( $id, '2020-01-01 00:00:00', '2020-01-01 00:00:00' );
		return $id;
	}

	/**
	 * Set dates directly, as wp_update_post would overwrite them.
	 *
	 * @param int    $id       Post ID.
	 * @param string $created  GMT creation time.
	 * @param string $modified GMT modified time.
	 */
	private function set_modified( int $id, string $created, string $modified ): void {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- test fixture.
		$wpdb->update(
			$wpdb->posts,
			array(
				'post_date_gmt'     => $created,
				'post_modified_gmt' => $modified,
			),
			array( 'ID' => $id )
		);
		clean_post_cache( $id );
	}

	/**
	 * Run the check.
	 */
	private function run_check(): Result {
		return ( new SampleContent() )->run( LaunchSite::env( 'production' ) );
	}

	/**
	 * Untouched post is a fix.
	 */
	public function test_untouched_post_is_fix(): void {
		$this->sample( 'post', 'hello-world' );
		$this->assertSame( Result::FIX, $this->run_check()->state() );
	}

	/**
	 * Untouched page is a fix.
	 */
	public function test_untouched_page_is_fix(): void {
		$this->sample( 'page', 'sample-page' );
		$this->assertSame( Result::FIX, $this->run_check()->state() );
	}

	/**
	 * Edited passes.
	 */
	public function test_edited_passes(): void {
		$id = $this->sample( 'post', 'hello-world' );
		$this->set_modified( $id, '2020-01-01 00:00:00', '2021-01-01 00:00:00' );
		$this->assertSame( Result::PASS, $this->run_check()->state() );
	}

	/**
	 * Edited, then restored to its first revision, passes: the modified time moved on (SPEC §12).
	 */
	public function test_edited_then_restored_passes(): void {
		$id = $this->sample( 'post', 'hello-world' );
		wp_update_post(
			array(
				'ID'           => $id,
				'post_content' => 'Changed by the owner.',
			)
		);
		$revisions = wp_get_post_revisions( $id );
		$this->assertNotEmpty( $revisions, 'The edit should leave a revision to restore.' );
		wp_restore_post_revision( reset( $revisions )->ID );

		$post = get_post( $id );
		$this->assertNotSame( $post->post_date_gmt, $post->post_modified_gmt, 'The restore should move the modified time.' );
		$this->assertSame( Result::PASS, $this->run_check()->state() );
	}

	/**
	 * Trashed passes.
	 */
	public function test_trashed_passes(): void {
		$this->sample( 'post', 'hello-world', 'trash' );
		$this->assertSame( Result::PASS, $this->run_check()->state() );
	}

	/**
	 * Draft passes.
	 */
	public function test_draft_passes(): void {
		$this->sample( 'post', 'hello-world', 'draft' );
		$this->assertSame( Result::PASS, $this->run_check()->state() );
	}

	/**
	 * One query only.
	 */
	public function test_runs_one_query(): void {
		global $wpdb;
		$this->sample( 'post', 'hello-world' );
		$before = $wpdb->num_queries;
		$this->run_check();
		$this->assertSame( 1, $wpdb->num_queries - $before );
	}
}
