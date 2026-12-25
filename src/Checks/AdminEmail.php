<?php
/**
 * Check 6: the admin email is a real address (SPEC §7).
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist\Checks;

use Performant\LaunchChecklist\Check;
use Performant\LaunchChecklist\Environment;
use Performant\LaunchChecklist\Result;

/**
 * Looks at the admin_email option. The address is shown, never stored or logged.
 */
final class AdminEmail implements Check {

	private const PLACEHOLDER_DOMAINS  = array( 'example.com', 'example.org', 'example.net', 'localhost' );
	private const PLACEHOLDER_SUFFIXES = array( '.test', '.local', '.invalid', '.example' );
	private const NOREPLY_PREFIXES     = array( 'noreply', 'no-reply', 'donotreply', 'do-not-reply' );

	/**
	 * Check id.
	 */
	public function id(): string {
		return 'admin-email';
	}

	/**
	 * Check label.
	 */
	public function label(): string {
		return __( 'Admin email', 'performant-launch-checklist' );
	}

	/**
	 * Look at the admin email.
	 *
	 * @param Environment $env The environment.
	 */
	public function run( Environment $env ): Result {
		unset( $env );
		$email = trim( (string) get_option( 'admin_email' ) );

		if ( ! $this->is_placeholder( strtolower( $email ) ) ) {
			return Result::pass();
		}

		return Result::fix(
			sprintf(
				/* translators: %s: the administration email address. Escaped where it is printed. */
				__( 'The administration email is %s, which looks like a placeholder.', 'performant-launch-checklist' ),
				$email
			),
			admin_url( 'options-general.php' ),
			__( 'Settings → General', 'performant-launch-checklist' )
		);
	}

	/**
	 * Whether a lower-cased address is a placeholder or a no-reply address.
	 *
	 * @param string $email Lower-cased address.
	 */
	private function is_placeholder( string $email ): bool {
		$at = strrpos( $email, '@' );
		if ( false === $at ) {
			return false;
		}

		$local  = substr( $email, 0, $at );
		$domain = substr( $email, $at + 1 );

		if ( in_array( $domain, self::PLACEHOLDER_DOMAINS, true ) ) {
			return true;
		}

		foreach ( self::PLACEHOLDER_SUFFIXES as $suffix ) {
			if ( str_ends_with( $domain, $suffix ) ) {
				return true;
			}
		}

		foreach ( self::NOREPLY_PREFIXES as $prefix ) {
			if ( str_starts_with( $local, $prefix ) ) {
				return true;
			}
		}

		return false;
	}
}
