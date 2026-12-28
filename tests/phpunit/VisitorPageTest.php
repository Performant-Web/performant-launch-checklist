<?php
/**
 * Covers SPEC §7 "Visitor check", flow 9.
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist\Tests;

use Performant\LaunchChecklist\VisitorPage;
use WP_UnitTestCase;

/**
 * VisitorPage on fixed answers.
 */
class VisitorPageTest extends WP_UnitTestCase {

	private function read( string $body, bool $https = true, array $headers = array(), int $status = 200 ): VisitorPage {
		return VisitorPage::read( $status, $headers, $body, $https );
	}

	public function test_status_2xx_passes_and_others_are_fixes() {
		$this->assertTrue( $this->read( '', true, array(), 200 )->status_ok() );
		$this->assertTrue( $this->read( '', true, array(), 204 )->status_ok() );
		$this->assertFalse( $this->read( '', true, array(), 404 )->status_ok() );
		$this->assertFalse( $this->read( '', true, array(), 500 )->status_ok() );
		$this->assertSame( 404, $this->read( '', true, array(), 404 )->status() );
	}

	public function test_robots_meta_noindex_in_any_case_and_order() {
		$this->assertTrue( $this->read( '<meta NAME="Robots" CONTENT="NoIndex, follow">' )->noindex() );
		$this->assertTrue( $this->read( '<meta content="noindex" name="robots">' )->noindex() );
		$this->assertFalse( $this->read( '<meta name="robots" content="index, follow">' )->noindex() );
		$this->assertFalse( $this->read( '<meta name="googlebot" content="noindex">' )->noindex() );
	}

	public function test_x_robots_tag_header() {
		$this->assertTrue( $this->read( '', true, array( 'X-Robots-Tag' => 'noindex' ) )->noindex() );
		$this->assertTrue( $this->read( '', true, array( 'x-robots-tag' => array( 'all', 'NoIndex' ) ) )->noindex() );
		$this->assertFalse( $this->read( '', true, array( 'x-robots-tag' => 'all' ) )->noindex() );
	}

	public function test_empty_body_reads_headers_only() {
		$page = $this->read( '', true, array( 'X-Robots-Tag' => 'noindex' ) );
		$this->assertTrue( $page->noindex() );
		$this->assertFalse( $page->mixed() );
	}

	/**
	 * An http:// resource is mixed content on an https home only.
	 *
	 * @dataProvider mixed_html
	 * @param string $html Page HTML.
	 */
	public function test_http_resource_is_mixed_on_https_only( string $html ) {
		$this->assertTrue( $this->read( $html )->mixed() );
		$this->assertFalse( $this->read( $html, false )->mixed() );
	}

	public static function mixed_html(): array {
		return array(
			'script'     => array( '<script src="http://a.test/x.js"></script>' ), // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedScript
			'stylesheet' => array( '<link rel="preload stylesheet" href="HTTP://a.test/x.css">' ),
			'image'      => array( '<img src="http://a.test/x.png">' ),
			'srcset'     => array( '<img src="https://a.test/x.png" srcset="https://a.test/a.png 1x, http://a.test/b.png 2x">' ),
			'iframe'     => array( '<iframe src="http://a.test/"></iframe>' ),
			'video'      => array( '<video src="http://a.test/v.mp4"></video>' ),
			'form'       => array( '<form action="http://a.test/post"></form>' ),
		);
	}

	public function test_links_and_safe_addresses_are_not_mixed() {
		// phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedScript -- fixed HTML, not output.
		$html = '<a href="http://a.test/">x</a><script src="https://a.test/x.js"></script>'
			. '<img src="//a.test/x.png"><link rel="icon" href="http://a.test/i.png">';
		$this->assertFalse( $this->read( $html )->mixed() );
	}
}
