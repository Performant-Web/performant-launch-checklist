=== Performant Launch Checklist ===
Tags: launch checklist, go live, pre-launch, noindex, site health
Requires at least: 6.8
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

One screen of ten automatic checks before a site goes live: search engines, tagline, site icon, sample content, admin email and more. Pass or fix.

== Description ==

Performant Launch Checklist is in development and not yet released.

== Frequently Asked Questions ==

= Doesn't Site Health already do this? =

Partly. WordPress's Site Health screen (Tools → Site Health) runs its own tests, and some of them cover the same ground as this plugin's ten checks. Here is what Site Health does for each one:

1. Search engines (noindex): Site Health also checks this. It reports when search engine visibility is turned off.
2. Site address (https): Site Health also checks this. It reports when the home address or the site address does not start with https://. This plugin checks whether the site address starts with http://.
3. Tagline: Site Health does not check this.
4. Site icon: Site Health does not check this.
5. Sample content: Site Health does not check this.
6. Admin email: Site Health does not check this.
7. Permalinks: Site Health does not check this.
8. Default category: Site Health does not check this.
9. Error display: Site Health also checks this. It reports debug mode when WP_DEBUG is on and either WP_DEBUG_DISPLAY (errors shown to visitors) or WP_DEBUG_LOG (errors written to a file) is on. This plugin also counts WP_DEBUG_DISPLAY as on unless it is set to false.
10. Maintenance mode: Site Health does not check this.

This plugin adds what Site Health does not have: an "Ignore this one" choice for each check, kept per site; sample content and the tagline; the admin email check; and awareness of the site's environment type (such as staging or development).

= Which admin emails count as placeholders? =

The admin email is flagged when it matches any of these:

* The domain is example.com, example.org, example.net or localhost.
* The domain ends with .test, .local, .invalid or .example.
* The part before the @ starts with noreply, no-reply, donotreply or do-not-reply.

Capital letters do not matter. This list is a starting point and may change in a later version.

= Can I run the checks from the command line? =

Yes. Run `wp performant-launch check` in WP-CLI. It prints one row per check.

* The command exits with 0 when no check needs a fix, and with 1 when at least one does. A check you have set to "Ignore this one" does not count.
* Add `--format=json` to get the same rows as JSON. Each row has `id`, `label`, `state` and `cause`.

The command only reads the checks. It does not change anything on the site and does not send any request.

= Can I add my own check? =

Yes. A check is a PHP class that implements `Performant\LaunchChecklist\Check`. Add it with the `perflaunch_checks` filter.

* `id()` returns a short, stable id. Use lowercase letters, digits, dashes and underscores. Any other id is dropped.
* `label()` returns the name shown on the screen.
* `run( Environment $env )` looks at the site and returns a `Result`. It should only read, never change anything or send a request.

A `Result` is one of these:

* `Result::pass()`: all is well.
* `Result::fix( $cause, $link, $link_label )`: something to fix before launch. The link is optional.
* `Result::expected( $cause )`: not a fix, because of the environment.
* `Result::not_checked( $cause )`: the check could not look.

Here is a short example:

```
add_filter( 'perflaunch_checks', function ( array $checks ): array {
	$checks[] = new My_Cache_Check();
	return $checks;
} );

final class My_Cache_Check implements \Performant\LaunchChecklist\Check {
	public function id(): string {
		return 'my-cache';
	}

	public function label(): string {
		return 'Cache is warmed';
	}

	public function run( \Performant\LaunchChecklist\Environment $env ): \Performant\LaunchChecklist\Result {
		if ( get_option( 'my_cache_warmed' ) ) {
			return \Performant\LaunchChecklist\Result::pass();
		}

		return \Performant\LaunchChecklist\Result::fix(
			'The cache has not been warmed yet.',
			admin_url( 'options-general.php?page=my-cache' ),
			'Warm the cache'
		);
	}
}
```

Some rules to know:

* The built-in checks come first. If two checks share an id, the earlier one is used and the other is not shown, so an added check cannot replace a built-in one.
* A fix link is shown only when it points to an admin page of this site. Added checks have no "Learn more" link.
* A check that throws an error, or returns something other than a `Result`, is shown as "Could not check". The other checks still show.
* An added check can be ignored like the others. If its plugin is removed, the ignored id stays stored, and it applies again when the check returns.

== Changelog ==

= 0.1.0 =
* In development.
* The top line says how many checks ran, in words (for example "None of the eleven checks needs fixing"), not a fixed "ten".
* "Ignore this one" on a check to fix, expected or could not check, and "Stop ignoring" to bring it back. Kept per site; administrators only.
* "Keep the ignore list when this plugin is deleted" checkbox on Tools → Launch Checklist. Unticked by default, so deleting the plugin removes everything; on multisite each site decides for itself.
