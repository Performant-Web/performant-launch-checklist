=== Performant Launch Checklist ===
Tags: launch checklist, go live, pre-launch, noindex, site health
Requires at least: 6.8
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

One screen of automatic checks before a site goes live: search engines, tagline, site icon, sample content, admin email and more. Pass or fix.

== Description ==

Performant Launch Checklist puts the small things that embarrass a site at launch on one screen: search engines still blocked, the default tagline, "Hello world!" still published, a placeholder admin email. Each check says pass or fix, and each fix says what to change and links to the setting.

Open Tools → Launch Checklist. The checks run only when that screen is opened or when you run the WP-CLI command. Nothing runs on a normal page load.

The screen runs eleven checks:

1. Search engines: search engine visibility is turned off in Settings → Reading.
2. Site address: the site address starts with http:// instead of https://.
3. Tagline: it is still WordPress's default, "Just another WordPress site".
4. Site icon: the site has no icon (favicon).
5. Sample content: the untouched "Hello world!" post or "Sample Page" is still published.
6. Admin email: the address looks like a placeholder.
7. Permalinks: links use the plain form (?p=123).
8. Default category: "Uncategorized" is the only category.
9. Error display: WP_DEBUG is on and errors are shown to visitors.
10. Maintenance mode: Performant Maintenance Mode is set to maintenance or coming soon. Not checked when that plugin is not active.
11. WooCommerce Coming soon: WooCommerce's Coming soon mode is on. Not checked when WooCommerce is not active.

Each row shows one state: Pass, Fix, Expected, Ignored, Not checked or Could not check. "Expected" means the environment explains it (for example, a staging site that discourages search engines), so it does not count as a fix. "Could not check" means that one check failed to run; the other rows still show.

The top line says how many things need fixing, or, when none does, how many checks ran. It is followed by "This list is not everything", because these checks do not cover page content, speed, forms or email delivery.

Features:

* "Ignore this one" on a row, kept per site, for a choice you have made on purpose. "Stop ignoring" brings the check back. Only administrators can use these.
* Environment awareness: WordPress's environment type (set with WP_ENVIRONMENT_TYPE in wp-config.php) decides which results are expected. When no type is set, the site counts as production.
* WP-CLI command `wp performant-launch check`, for a deploy gate. See the FAQ.
* A Copy diagnostics block on the screen, for a support request. It holds no email address and no full web address.
* Other plugins can add checks with the `perflaunch_checks` filter. See the FAQ.
* No outside connections. The plugin sends no request and stores no results. It writes only its own ignore list and its "keep data" choice.

== Frequently Asked Questions ==

= Doesn't Site Health already do this? =

Partly. WordPress's Site Health screen (Tools → Site Health) runs its own tests, and some of them cover the same ground as this plugin's checks. Here is what Site Health does for each one:

1. Search engines (noindex): Site Health also checks this. It reports when search engine visibility is turned off.
2. Site address (https): Site Health also checks this. It reports when the site is not using HTTPS. This plugin checks whether the site address starts with http://.
3. Tagline: Site Health does not check this.
4. Site icon: Site Health does not check this.
5. Sample content: Site Health does not check this.
6. Admin email: Site Health does not check this.
7. Permalinks: Site Health does not check this.
8. Default category: Site Health does not check this.
9. Error display: Site Health also checks this. It reports debug mode when WP_DEBUG is on and either WP_DEBUG_DISPLAY (errors shown to visitors) or WP_DEBUG_LOG (errors written to a file) is on. This plugin also counts WP_DEBUG_DISPLAY as on unless it is set to false.
10. Maintenance mode: Site Health does not check this.
11. WooCommerce Coming soon: Site Health does not check this.

This plugin adds what Site Health does not have: an "Ignore this one" choice for each check, kept per site; sample content and the tagline; the admin email check; the WooCommerce Coming soon check; and awareness of the site's environment type (such as staging or development).

= Which admin emails count as placeholders? =

The admin email is flagged when it matches any of these:

* The domain is example.com, example.org, example.net or localhost.
* The domain ends with .test, .local, .invalid or .example.
* The part before the @ starts with noreply, no-reply, donotreply or do-not-reply.

Capital letters do not matter. This list is a starting point and may change in a later version.

= Can I run the checks from the command line? =

Yes. Run `wp performant-launch check` in WP-CLI. It prints one row per check, then the top line.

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
* First release.
* Eleven checks on Tools → Launch Checklist: search engines, site address, tagline, site icon, sample content, admin email, permalinks, default category, error display, Performant Maintenance Mode and WooCommerce Coming soon. Each row says Pass, Fix, Expected, Ignored, Not checked or Could not check, and each fix has a one-line cause and a link to the setting.
* The top line says how many checks ran, in words (for example "None of the eleven checks needs fixing"), and how many things need fixing when some do.
* "Ignore this one" on a row that needs fixing, is expected or could not be checked, and "Stop ignoring" to bring it back. Kept per site; administrators only.
* Environment awareness, from WordPress's environment type: on staging, development and local sites, the search engines and WooCommerce Coming soon checks show as expected instead of fix; on development and local sites, the site address and error display checks do too.
* WP-CLI command `wp performant-launch check`: one row per check, exit code 1 when something needs fixing, and `--format=json`.
* Copy diagnostics block for support requests. It holds no email address and no full web address.
* Other plugins can add checks with the `perflaunch_checks` filter.
* "Keep the ignore list when this plugin is deleted" checkbox on Tools → Launch Checklist. Unticked by default, so deleting the plugin removes everything; on multisite each site decides for itself.
