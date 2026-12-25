<?php
/**
 * The WP-CLI command (SPEC F5, §8 flow 5).
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist;

/**
 * `wp performant-launch check`. The logic is in report() and exit_code() so PHPUnit can prove
 * it without a WP-CLI runtime. Shell access is the permission; nothing is written or requested.
 */
final class Cli {

	/**
	 * Checks the site against the launch checklist. Exits 1 when at least one check needs a fix.
	 *
	 * ## OPTIONS
	 *
	 * [--format=<format>]
	 * : Render output in a particular format.
	 * ---
	 * default: table
	 * options:
	 *   - table
	 *   - json
	 * ---
	 *
	 * @param string[]              $args       Positional arguments (unused).
	 * @param array<string, string> $assoc_args Flags.
	 */
	public function check( array $args, array $assoc_args ): void {
		unset( $args );
		$results = ( new Registry() )->run( Environment::from_wordpress(), new Ignored() );
		$rows    = $this->report( $results );
		$format  = $assoc_args['format'] ?? 'table';

		if ( 'json' === $format ) {
			\WP_CLI\Utils\format_items( 'json', $rows, array( 'id', 'label', 'state', 'cause' ) );
		} else {
			\WP_CLI\Utils\format_items( $format, $rows, array( 'id', 'state', 'cause' ) );
			$summary = new Summary();
			\WP_CLI::log( $summary->headline( $results ) );
			if ( '' !== $summary->note( $results ) ) {
				\WP_CLI::log( $summary->note( $results ) );
			}
		}

		if ( 0 !== $this->exit_code( $results ) ) {
			\WP_CLI::halt( 1 );
		}
	}

	/**
	 * One row per check, in Registry order.
	 *
	 * @param array<string, Result> $results Results by id.
	 * @return array<int, array{id: string, label: string, state: string, cause: string}>
	 */
	public function report( array $results ): array {
		$labels = array();
		foreach ( ( new Registry() )->checks() as $check ) {
			$labels[ $check->id() ] = $check->label();
		}

		$rows = array();
		foreach ( $results as $id => $result ) {
			$rows[] = array(
				'id'    => (string) $id,
				'label' => $labels[ $id ] ?? (string) $id,
				'state' => $result->state(),
				'cause' => $result->cause(),
			);
		}

		return $rows;
	}

	/**
	 * 1 when any check is a fix; ignored, expected, not checked and could-not-check never count.
	 *
	 * @param array<string, Result> $results Results by id.
	 */
	public function exit_code( array $results ): int {
		return ( new Summary() )->count_fixes( $results ) > 0 ? 1 : 0;
	}
}
