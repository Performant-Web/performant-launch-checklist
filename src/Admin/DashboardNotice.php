<?php
/**
 * The Dashboard search-engines notice (SPEC §7 "v0.3 scope", the one exception to §6.3).
 *
 * @package Performant\LaunchChecklist
 */

namespace Performant\LaunchChecklist\Admin;

use Performant\LaunchChecklist\Environment;
use Performant\LaunchChecklist\Ignored;
use Performant\LaunchChecklist\Result;

/**
 * Says so on the Dashboard when a production site asks search engines to stay away. Plugin adds
 * print_notice() to admin_notices only once load-index.php has fired, so no other screen runs it.
 * Reads options and user meta only: no request, nothing fixed.
 */
final class DashboardNotice {

	public const META_KEY = 'perflaunch_dismissed_noindex_notice';

	public const ACTION = 'perflaunch_dismiss_noindex_notice';

	/**
	 * Constructor.
	 *
	 * @param Environment|null $environment Tests pass one; otherwise the site's is read when needed.
	 */
	public function __construct( private ?Environment $environment = null ) {}

	/**
	 * Hook the notice. Called on load-index.php only.
	 */
	public function register(): void {
		add_action( 'admin_notices', array( $this, 'print_notice' ) );
	}

	/**
	 * Whether the notice shows now. Cheapest test first.
	 */
	public function should_show(): bool {
		if ( is_network_admin() || '0' !== (string) get_option( 'blog_public' ) ) {
			return false;
		}

		$environment = $this->environment ?? Environment::from_wordpress();

		return 'production' === $environment->type()
			&& current_user_can( 'manage_options' )
			&& ! ( new Ignored() )->has( 'noindex' )
			&& ! $this->dismissed_recently();
	}

	/**
	 * Print the notice when it applies.
	 */
	public function print_notice(): void {
		if ( ! $this->should_show() ) {
			return;
		}

		$reading = '<a href="' . esc_url( admin_url( 'options-reading.php' ) ) . '">' . esc_html__( 'Settings → Reading', 'performant-launch-checklist' ) . '</a>';
		?>
		<div class="notice notice-warning">
			<p><strong><?php echo esc_html__( 'This site is asking search engines to stay away.', 'performant-launch-checklist' ); ?></strong></p>
			<p>
				<?php
				printf(
					/* translators: %s: link to Settings → Reading. */
					esc_html__( 'To change it, go to %s and untick "Discourage search engines from indexing this site".', 'performant-launch-checklist' ),
					wp_kses( $reading, array( 'a' => array( 'href' => array() ) ) )
				);
				?>
				<a href="<?php echo esc_url( admin_url( 'tools.php?page=' . Screen::SLUG ) ); ?>"><?php echo esc_html__( 'See the launch checklist', 'performant-launch-checklist' ); ?></a>
				|
				<a href="<?php echo esc_url( Result::guide_url( 'noindex' ) ); ?>"><?php echo esc_html__( 'Learn more', 'performant-launch-checklist' ); ?></a>
			</p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="<?php echo esc_attr( self::ACTION ); ?>">
				<?php wp_nonce_field( self::ACTION ); ?>
				<p><button type="submit" class="button"><?php echo esc_html__( 'Dismiss for 30 days', 'performant-launch-checklist' ); ?></button></p>
			</form>
		</div>
		<?php
	}

	/**
	 * Whether this user dismissed it on this site within the last 30 days.
	 */
	private function dismissed_recently(): bool {
		$stored = get_user_meta( get_current_user_id(), self::META_KEY, true );
		$at     = is_array( $stored ) ? ( $stored[ get_current_blog_id() ] ?? null ) : null;

		return is_int( $at ) && time() - $at < 30 * DAY_IN_SECONDS;
	}
}
