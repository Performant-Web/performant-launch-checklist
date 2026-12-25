<?php
/**
 * Covers SPEC §6.1: a run changes nothing.
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist\Tests;

use Performant\LaunchChecklist\Environment;
use Performant\LaunchChecklist\Ignored;
use Performant\LaunchChecklist\Registry;
use WP_UnitTestCase;

/**
 * A run writes no option and no post.
 */
class ReadOnlyTest extends WP_UnitTestCase {

	public function test_run_leaves_options_and_posts_as_they_were() {
		$this->factory()->post->create( array( 'post_name' => 'hello-world' ) );
		$modified = static fn(): array => get_posts(
			array(
				'post_type'   => 'any',
				'post_status' => 'any',
				'numberposts' => -1,
				'orderby'     => 'ID',
				'order'       => 'ASC',
			)
		);
		$dates    = static fn(): array => array_map( static fn( $p ): string => $p->ID . $p->post_modified_gmt, $modified() );

		$options_before = wp_load_alloptions( true );
		$dates_before   = $dates();

		( new Registry() )->run( Environment::from_wordpress(), new Ignored() );

		$this->assertSame( $options_before, wp_load_alloptions( true ) );
		$this->assertSame( $dates_before, $dates() );
	}
}
