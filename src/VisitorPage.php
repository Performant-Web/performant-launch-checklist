<?php
/**
 * What one fetched page says to a visitor (SPEC §7 "Visitor check", §9).
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist;

use WP_HTML_Tag_Processor;

/**
 * Immutable. Reads an answer someone else fetched: it makes no request, and keeps no
 * address, header value or body text, only the status and two yes-or-no answers.
 */
final class VisitorPage {

	private const SRC_TAGS = array( 'SCRIPT', 'IMG', 'IFRAME', 'VIDEO', 'AUDIO', 'SOURCE', 'EMBED' );

	/**
	 * Use read().
	 *
	 * @param int  $status  HTTP status code.
	 * @param bool $noindex A robots meta tag or X-Robots-Tag header says noindex.
	 * @param bool $has_mixed An https page loads an http:// resource.
	 */
	private function __construct(
		private int $status,
		private bool $noindex,
		private bool $has_mixed
	) {
	}

	/**
	 * Read one fetched answer.
	 *
	 * @param int                      $status     Status code.
	 * @param array|\ArrayAccess|mixed $headers    As wp_remote_retrieve_headers() returns them.
	 * @param string                   $body       The page's HTML.
	 * @param bool                     $https_home Whether the home address is https.
	 */
	public static function read( int $status, $headers, string $body, bool $https_home ): self {
		$noindex = self::header_says_noindex( $headers );
		$found   = false;

		if ( '' !== $body ) {
			$noindex = self::scan( new WP_HTML_Tag_Processor( $body ), $https_home, $found ) || $noindex;
		}

		return new self( $status, $noindex, $https_home && $found );
	}

	/**
	 * Status code.
	 */
	public function status(): int {
		return $this->status;
	}

	/**
	 * Whether the status is 2xx.
	 */
	public function status_ok(): bool {
		return $this->status >= 200 && $this->status <= 299;
	}

	/**
	 * Whether noindex was found.
	 */
	public function noindex(): bool {
		return $this->noindex;
	}

	/**
	 * Whether mixed content was found.
	 */
	public function mixed(): bool {
		return $this->has_mixed;
	}

	/**
	 * Any X-Robots-Tag value containing noindex.
	 *
	 * @param mixed $headers Header dictionary or array.
	 */
	private static function header_says_noindex( $headers ): bool {
		if ( ! is_iterable( $headers ) ) {
			return false;
		}
		foreach ( $headers as $name => $value ) {
			if ( 'x-robots-tag' !== strtolower( (string) $name ) ) {
				continue;
			}
			foreach ( (array) $value as $one ) {
				if ( is_string( $one ) && false !== stripos( $one, 'noindex' ) ) {
					return true;
				}
			}
		}
		return false;
	}

	/**
	 * Walk the tags once; return whether a robots meta says noindex, set $found by reference.
	 *
	 * @param WP_HTML_Tag_Processor $tags       Processor over the body.
	 * @param bool                  $check_mixed Whether to look for mixed content.
	 * @param bool                  $found      Set to true when mixed content is found.
	 */
	private static function scan( WP_HTML_Tag_Processor $tags, bool $check_mixed, bool &$found ): bool {
		$noindex = false;
		while ( $tags->next_tag() ) {
			$tag = (string) $tags->get_tag();
			if ( 'META' === $tag ) {
				$noindex = $noindex || self::is_noindex_meta( $tags );
			}
			if ( $check_mixed && ! $found ) {
				$found = self::loads_http( $tags, $tag );
			}
		}
		return $noindex;
	}

	/**
	 * A meta tag named robots whose content contains noindex.
	 *
	 * @param WP_HTML_Tag_Processor $tags Processor at a meta tag.
	 */
	private static function is_noindex_meta( WP_HTML_Tag_Processor $tags ): bool {
		$name    = $tags->get_attribute( 'name' );
		$content = $tags->get_attribute( 'content' );
		return is_string( $name ) && is_string( $content )
			&& 'robots' === strtolower( trim( $name ) )
			&& false !== stripos( $content, 'noindex' );
	}

	/**
	 * Whether this tag loads something from an http:// address.
	 *
	 * @param WP_HTML_Tag_Processor $tags Processor at a tag.
	 * @param string                $tag  Upper-case tag name.
	 */
	private static function loads_http( WP_HTML_Tag_Processor $tags, string $tag ): bool {
		$urls = array();
		if ( in_array( $tag, self::SRC_TAGS, true ) ) {
			$urls[] = $tags->get_attribute( 'src' );
		}
		if ( 'LINK' === $tag ) {
			$rel = $tags->get_attribute( 'rel' );
			if ( is_string( $rel ) && in_array( 'stylesheet', (array) preg_split( '/\s+/', strtolower( trim( $rel ) ) ), true ) ) {
				$urls[] = $tags->get_attribute( 'href' );
			}
		}
		if ( 'OBJECT' === $tag ) {
			$urls[] = $tags->get_attribute( 'data' );
		}
		if ( 'FORM' === $tag ) {
			$urls[] = $tags->get_attribute( 'action' );
		}
		if ( 'IMG' === $tag || 'SOURCE' === $tag ) {
			$srcset = $tags->get_attribute( 'srcset' );
			foreach ( is_string( $srcset ) ? explode( ',', $srcset ) : array() as $candidate ) {
				$urls[] = strtok( trim( $candidate ), " \t\r\n" );
			}
		}
		foreach ( $urls as $url ) {
			if ( is_string( $url ) && 0 === stripos( trim( $url ), 'http://' ) ) {
				return true;
			}
		}
		return false;
	}
}
