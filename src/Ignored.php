<?php
/**
 * The per-site list of ignored checks (SPEC §9, flow 3).
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist;

/**
 * Stores check ids in one option that is not autoloaded, so the list costs one read when the
 * screen runs and nothing on a normal page load. Each site keeps its own list (multisite).
 */
final class Ignored {

	private const OPTION = 'perflaunch_ignored';

	/**
	 * Every ignored check id on this site, sorted.
	 *
	 * @return string[]
	 */
	public function all(): array {
		$ids = get_option( self::OPTION, array() );

		return is_array( $ids ) ? array_values( array_filter( $ids, 'is_string' ) ) : array();
	}

	/**
	 * Whether this check is ignored on this site.
	 *
	 * @param string $id Check id.
	 */
	public function has( string $id ): bool {
		return in_array( $id, $this->all(), true );
	}

	/**
	 * Ignores a check. An id that is not in $known_ids is refused and nothing is stored: the
	 * Registry's ids are passed in, so a check added through the perflaunch_checks filter can be ignored.
	 *
	 * @param string   $id        Check id.
	 * @param string[] $known_ids Ids the Registry knows.
	 * @return bool False when the id is unknown.
	 */
	public function add( string $id, array $known_ids ): bool {
		if ( ! in_array( $id, $known_ids, true ) ) {
			return false;
		}

		$ids   = $this->all();
		$ids[] = $id;
		$this->save( $ids );

		return true;
	}

	/**
	 * Stops ignoring a check. Removing the last id deletes the option, so a site with nothing
	 * ignored has no row at all.
	 *
	 * @param string $id Check id.
	 * @return bool False when the id was not ignored.
	 */
	public function remove( string $id ): bool {
		$ids = $this->all();
		if ( ! in_array( $id, $ids, true ) ) {
			return false;
		}

		$this->save( array_values( array_diff( $ids, array( $id ) ) ) );

		return true;
	}

	/**
	 * Writes the list sorted and unique, or deletes the option when it is empty.
	 *
	 * @param string[] $ids Check ids.
	 */
	private function save( array $ids ): void {
		$ids = array_values( array_unique( $ids ) );
		sort( $ids );

		if ( array() === $ids ) {
			delete_option( self::OPTION );
			return;
		}

		update_option( self::OPTION, $ids, false );
	}
}
