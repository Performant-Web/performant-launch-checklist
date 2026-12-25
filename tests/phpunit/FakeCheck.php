<?php
/**
 * A check with a fixed answer, for the Registry tests.
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist\Tests;

use Performant\LaunchChecklist\Check;
use Performant\LaunchChecklist\Environment;
use Performant\LaunchChecklist\Result;

/**
 * A check with a fixed answer, or one that throws.
 */
class FakeCheck implements Check {

	/**
	 * Constructor.
	 *
	 * @param string      $id     Id.
	 * @param Result|null $result Answer; null throws.
	 */
	public function __construct( private string $id, private ?Result $result ) {
	}

	public function id(): string {
		return $this->id;
	}

	public function label(): string {
		return $this->id;
	}

	public function run( Environment $env ): Result {
		unset( $env );
		if ( null === $this->result ) {
			throw new \RuntimeException( 'It broke.' );
		}
		return $this->result;
	}
}
