<?php
/**
 * One check's answer (SPEC §9).
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist;

/**
 * Immutable value object. "error" is "Could not check": it is neither a fix nor a pass,
 * so Summary counts it as neither.
 */
final class Result {

	public const PASS        = 'pass';
	public const FIX         = 'fix';
	public const EXPECTED    = 'expected';
	public const IGNORED     = 'ignored';
	public const NOT_CHECKED = 'not_checked';
	public const ERROR       = 'error';

	private const STATES = array( self::PASS, self::FIX, self::EXPECTED, self::IGNORED, self::NOT_CHECKED, self::ERROR );

	private const GUIDE = 'https://performantweb.com/guides/launch-checklist/';

	/**
	 * Use the named constructors.
	 *
	 * @param string $state      One of the STATES.
	 * @param string $cause      Plain text; may be empty for a pass.
	 * @param string $link       Admin URL, or empty.
	 * @param string $link_label Text of the link.
	 * @param string $learn_more Guide URL, or empty until the check sets it.
	 */
	private function __construct(
		private string $state,
		private string $cause = '',
		private string $link = '',
		private string $link_label = '',
		private string $learn_more = ''
	) {
	}

	/**
	 * The check looked and all is well.
	 */
	public static function pass(): self {
		return new self( self::PASS );
	}

	/**
	 * Something to fix before launch.
	 *
	 * @param string $cause      What is wrong.
	 * @param string $link       Admin URL where it is fixed.
	 * @param string $link_label Text of the link.
	 */
	public static function fix( string $cause, string $link = '', string $link_label = '' ): self {
		return new self( self::FIX, $cause, $link, $link_label );
	}

	/**
	 * Not a fix because of the environment (for example a hidden staging site).
	 *
	 * @param string $cause Why it is expected.
	 */
	public static function expected( string $cause ): self {
		return new self( self::EXPECTED, $cause );
	}

	/**
	 * The check could not look (for example it needs a plugin that is not active).
	 *
	 * @param string $cause Why it was not checked.
	 */
	public static function not_checked( string $cause ): self {
		return new self( self::NOT_CHECKED, $cause );
	}

	/**
	 * "Could not check": the check failed to run.
	 *
	 * @param string $cause What went wrong.
	 */
	public static function error( string $cause ): self {
		return new self( self::ERROR, $cause );
	}

	/**
	 * The guide URL for a check id. The one place it is built.
	 *
	 * @param string $id Check id.
	 */
	public static function guide_url( string $id ): string {
		return self::GUIDE . '#' . $id;
	}

	/**
	 * A copy with another state (the Ignored layer), keeping cause and link.
	 *
	 * @param string $state One of the states.
	 *
	 * @throws \InvalidArgumentException When the state is unknown.
	 */
	public function with_state( string $state ): self {
		if ( ! in_array( $state, self::STATES, true ) ) {
			throw new \InvalidArgumentException( 'Unknown result state.' );
		}
		$copy        = clone $this;
		$copy->state = $state;
		return $copy;
	}

	/**
	 * A copy that links to the guide for a check id.
	 *
	 * @param string $id Check id.
	 */
	public function with_guide( string $id ): self {
		$copy             = clone $this;
		$copy->learn_more = self::guide_url( $id );
		return $copy;
	}

	/**
	 * The state.
	 */
	public function state(): string {
		return $this->state;
	}

	/**
	 * The cause, plain text.
	 */
	public function cause(): string {
		return $this->cause;
	}

	/**
	 * The admin URL, or empty.
	 */
	public function link(): string {
		return $this->link;
	}

	/**
	 * The link text.
	 */
	public function link_label(): string {
		return $this->link_label;
	}

	/**
	 * The guide URL, or empty.
	 */
	public function learn_more(): string {
		return $this->learn_more;
	}
}
