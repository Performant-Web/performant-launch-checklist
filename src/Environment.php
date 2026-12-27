<?php
/**
 * The site's environment, read once per run (SPEC §9, F3).
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist;

/**
 * Says which checks the environment changes. Tests build it with the constructor, because
 * wp_get_environment_type() caches its answer and constants can't be redefined.
 */
final class Environment {

	private const TYPES = array( 'local', 'development', 'staging', 'production' );

	/**
	 * Which environment types make a check's finding expected.
	 */
	private const EXPECTED = array(
		'noindex'         => array( 'staging', 'local', 'development' ),
		'https'           => array( 'local', 'development' ),
		'debug-display'   => array( 'local', 'development' ),
		'woo-coming-soon' => array( 'staging', 'local', 'development' ),
	);

	/**
	 * Normalised environment type.
	 *
	 * @var string
	 */
	private string $type;

	/**
	 * Constructor.
	 *
	 * @param string $type          Environment type; an unknown word counts as production.
	 * @param bool   $debug         WP_DEBUG.
	 * @param bool   $debug_display WP_DEBUG_DISPLAY.
	 * @param bool   $is_set        Whether the owner set the type (else it counts as production).
	 */
	public function __construct(
		string $type,
		private bool $debug = false,
		private bool $debug_display = true,
		private bool $is_set = true
	) {
		$this->type = in_array( $type, self::TYPES, true ) ? $type : 'production';
	}

	/**
	 * Read the real site.
	 */
	public static function from_wordpress(): self {
		$env_var = getenv( 'WP_ENVIRONMENT_TYPE' );
		$is_set  = ( defined( 'WP_ENVIRONMENT_TYPE' ) && '' !== WP_ENVIRONMENT_TYPE )
			|| ( false !== $env_var && '' !== $env_var );

		return new self(
			wp_get_environment_type(),
			defined( 'WP_DEBUG' ) && WP_DEBUG,
			! defined( 'WP_DEBUG_DISPLAY' ) || (bool) WP_DEBUG_DISPLAY,
			$is_set
		);
	}

	/**
	 * The environment type.
	 */
	public function type(): string {
		return $this->type;
	}

	/**
	 * Whether the owner set the type; when not, the screen says it counts as production.
	 */
	public function is_set(): bool {
		return $this->is_set;
	}

	/**
	 * WP_DEBUG.
	 */
	public function debug(): bool {
		return $this->debug;
	}

	/**
	 * WP_DEBUG_DISPLAY.
	 */
	public function debug_display(): bool {
		return $this->debug_display;
	}

	/**
	 * Whether this environment makes the check's finding expected, not a fix.
	 *
	 * @param string $check_id Check id.
	 */
	public function expects( string $check_id ): bool {
		return in_array( $this->type, self::EXPECTED[ $check_id ] ?? array(), true );
	}
}
