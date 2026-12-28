# SPEC: Performant Launch Checklist

<!-- This file moves to a public repo. Facts about other plugins only: nothing about the companies behind them, and nothing about our plans. -->

| Field | Value |
| --- | --- |
| Slug | `performant-launch-checklist` (free on WordPress.org: yes, checked 2026-12-25; recheck before the repo is created) |
| Status | approved 2026-12-25 |
| Category | site-health-performance |
| Last updated | 2026-12-28 (release gate: readme, SPEC and rollback checked against main; v0.2 included; v0.3 visitor check, DECISIONS row 136) |
| Minimum versions | WordPress 6.8, PHP 8.0 (factory `research/PRODUCTION_PROFILE.md`) |
| Research | factory `research/performant-launch-checklist.md` |
| Prefix | `perflaunch_` (options, hooks); namespace `Performant\LaunchChecklist`; CLI `wp performant-launch` |

## 1. One-liner
One screen of automatic checks before a site goes live: search engines, tagline, site icon, sample content, admin email and more. Pass or fix. (Eleven checks in the first release: ten from v0.1 and check 11 from v0.2.)

## 2. The problem and who has it
Someone is about to hand over or open a site. The things that embarrass them are small and easy to miss: search engines still blocked, "Just another WordPress site" under the name, "Hello world!" on the home page. Today they check by hand from a list in their head.

| User | Job they hire it for | How they'll judge it |
| --- | --- | --- |
| Agency or freelancer | Check a client site before handing it over | Ten answers in under a minute, each with where to fix it, and no false alarms in front of the client |
| Site owner | Be sure nothing was left on from building | Plain "fix" or "pass", in words they understand |
| Developer | Gate a deploy | `wp performant-launch check` and its exit code |

## 3. Evidence: the pains we fix
**No complaint or forum thread asking for this was found** (research, 2026-12-25). The need is unproven. The plugin is built on a known habit (people check these by hand), not on a counted pain. The risks below are what a tool like this can get wrong; each has a test in §12.

| # | Risk (what would make it worse than a list on paper) | Source | Our answer |
| --- | --- | --- | --- |
| R1 | Telling someone their site is not ready when it is | Research, "What could go wrong" | Every check is one function with a test; "expected" and "ignore" (F3, F4) |
| R2 | A staging site flagged for noindex being on | `wp_get_environment_type()` [docs](https://developer.wordpress.org/reference/functions/wp_get_environment_type/) | "Expected on staging" (F3) |
| R3 | A check going stale when WordPress changes a default | Research | One class per check, one test per check, defaults read from WordPress, not copied (§9) |
| R4 | A tool that says "ready" when it only looked at ten things | Research | The line says what it checked and names what it did not (F2) |

## 4. Competitors and our angle

Figures from the WordPress.org plugin directory API, 2026-12-25. Pages were not read in detail; the descriptions below are the directory's.

| Plugin | Active installs | Last updated | Rating | Does well | Falls short |
| --- | --- | --- | --- | --- | --- |
| [PublishPress Checklists](https://wordpress.org/plugins/publishpress-checklists/) | 3,000+ | 2026-12-10 | 5.0 (24) | Rules a post must meet before it is published | Per post, not per site |
| [Pre-Publish Checklist](https://wordpress.org/plugins/pre-publish-checklist/) | 900+ | 2026-01-19 | 5.0 (11) | Same, per post | Per post, not per site |
| [Search engines blocked warning](https://wordpress.org/plugins/search-engines-blocked-warning/) | 500+ | 2026-01-27 | none | One warning when search engines are discouraged | One check |
| [SiteCare – Search Engine Visibility](https://wordpress.org/plugins/discourage-search-engines-notifier/) | 100+ | 2026-11-05 | 5.0 (4) | One warning | One check |
| [Ellie's Checklist](https://wordpress.org/plugins/ellies-checklist/) | 60+ | 2026-11-26 | 5.0 (1) | A manual list | Does not check anything |

WordPress's own Site Health screen exists; which of our checks (ten in v0.1, eleven with v0.2) it already covers is not checked line by line (§15.1).

**Our angle in one sentence:** the only one of these that looks at the whole site and not one setting, and says "expected" on a staging site instead of crying wolf. *("Only one": true of the search results of 2026-12-25; recheck before it goes in public copy.)*

**Parity with the closest competitor's free version** (Search engines blocked warning, read from its directory listing 2026-12-25; not installed):

| Their free version | Ours (v0.1 / later / not doing) | Where |
| --- | --- | --- |
| Warns when search engines are discouraged | v0.1 | F1, check 1 |
| Warning shown in the admin outside its own page | v0.3, Dashboard only | §7 v0.3 scope, `dashboard-noindex`; §6.3's one named exception (DECISIONS row 136). The same line is the first thing on our screen |
| (not read) whether it can be dismissed | v0.1, per check, kept | F4 |

## 5. Search keywords

| Field | Value |
| --- | --- |
| Head keyword phrase (in the name) | launch checklist |
| Tags (up to 5) | launch checklist, go live, pre-launch, noindex, site health |
| Other phrases for the readme | site launch, search engine visibility, discourage search engines, before going live |

Chosen from the research's searches ("launch checklist", "go live checklist", "site launch"); volumes not measured.

## 6. Must never
1. **Fix anything itself.** It reads and links to the setting. No check writes an option, post or file. Test: a run leaves every option except `perflaunch_ignored` and every post unchanged.
2. **Never send a request off the site; requests to the site's own pages only when the owner runs the check.** Every check in the table of §7 reads WordPress's own options, constants and posts, with no HTTP call. The one exception (v0.3, DECISIONS row 136, Mike 2026-12-28) is the visitor check in "v0.3 scope": it fetches only the site's own `home_url()` pages, and only when the owner presses its Check button. Opening the screen, the CLI and every other code path send no request.
3. **Add anything outside its own screen.** No admin notice, admin-bar item, dashboard widget or Site Health test, not even after activation (design guidance 6). One named exception (v0.3, DECISIONS row 136, Mike 2026-12-28): the single Dashboard notice in "v0.3 scope" below, when a production site tells search engines to stay away. Nothing else is added anywhere.
4. **Run on a normal page load.** Checks run only when the screen is opened or the CLI command is run; results are never stored (the v0.3 visitor check stores its last result only, see "v0.3 scope"). The v0.3 notice is not a check: it reads two values already loaded (`blog_public` and the environment type), only on the Dashboard screen, and never on the front end.
5. **Say "ready" without saying what it looked at.** The line reads "None of the N checks needs fixing", N being the number of checks that ran (eleven in the first release), and "This list is not everything".
6. **Raise an alarm for something the owner chose.** An ignored check never counts as a fix, and the choice is kept across updates.
7. **Install, recommend or advertise another plugin.**

## 7. Scope

All free. The first release (0.1.0) is the v0.1 scope (checks 1 to 10 below) and the v0.2 items (check 11 and checks added by other code, further down), on one screen.

| # | Check (id) | Fix when | Link to |
| --- | --- | --- | --- |
| 1 | Search engines (`noindex`) | `blog_public` is `0` | Settings → Reading |
| 2 | Site address (`https`) | `home_url()` starts with `http://` | Settings → General |
| 3 | Tagline (`tagline`) | `blogdescription` equals "Just another WordPress site" in English or in the site's language | Settings → General |
| 4 | Site icon (`site-icon`) | `has_site_icon()` is false | Customizer or Site Editor, as the theme offers |
| 5 | Sample content (`sample-content`) | a published post with the slug `hello-world`, or a published page with the slug `sample-page`, whose modified time equals its created time (never edited) | Posts or Pages |
| 6 | Admin email (`admin-email`) | `admin_email` is on `example.com`, `example.org`, `example.net`, `localhost` or a `.test`, `.local`, `.invalid` or `.example` domain, or starts with `noreply`, `no-reply`, `donotreply` or `do-not-reply` | Settings → General |
| 7 | Permalinks (`permalinks`) | `permalink_structure` is empty (plain) | Settings → Permalinks |
| 8 | Default category (`default-category`) | the only category is the default one and its slug is WordPress's default ("uncategorized" in English) | Posts → Categories |
| 9 | Error display (`debug-display`) | `WP_DEBUG` is on and `WP_DEBUG_DISPLAY` is not `false` | Not a setting: says it is in `wp-config.php` and what to set |
| 10 | Maintenance mode (`maintenance`) | Performant Maintenance Mode is active and its mode is not Live | Its own screen. If it is not installed: "Not checked", not counted |

| Capability | In v0.1 |
| --- | --- |
| The ten checks, each pass, fix, expected, ignored or not checked | yes |
| "Ignore this one" and "Stop ignoring", kept per site | yes |
| Environment awareness from `wp_get_environment_type()` | yes (F3) |
| `wp performant-launch check` with an exit code | yes |
| Copy diagnostics (CORE C8) | yes |

**Not doing (v1), and why:** fixing for the owner (a wrong automatic change to a client site is worse than a link); a saved report (not asked for, nothing to build on until there are users; checks added by other code are in, F7); a re-check after updates (needs background work, and rule 4); a check of page content, speed, forms or email delivery (other plugins' jobs, and each needs a request or a judgment); WooCommerce's own Coming soon setting (§15.3; now check 11, v0.2); a notice anywhere else, apart from the v0.3 Dashboard notice (rule 3).

### v0.2 scope (written 2026-12-26)

Written from every line of this file that says "later": the parity table of §4 has no row marked later (every row is v0.1 or not doing), so v0.2 comes from §7's deferred lines and §15.3. **v0.2** items are free, need no outside connection, no dependency and no new personal data. Everything v0.1 says stays as written; where v0.2 changes a v0.1 sentence, the change is stated here. These items ship in the first release, 0.1.0 (Mike, 2026-12-28).

| # | Item (id) | Fix when | Link to | Mark |
| --- | --- | --- | --- | --- |
| 11 | WooCommerce Coming soon (`woo-coming-soon`) | WooCommerce is active and its Coming soon setting is on | WooCommerce's own settings screen. If WooCommerce is not active: "Not checked", not counted | **v0.2** (F6) |
| n/a | Checks added through `perflaunch_checks` (`custom-checks`) | an added check says it needs fixing | whatever link that check gives | **v0.2** (F7) |

| Capability | In v0.2 |
| --- | --- |
| Check 11, in the same states as checks 1 to 10, with the same ignore and environment rules | yes (F6) |
| A check added by the filter shows on the screen and in the CLI, counts, and can be ignored | yes (F7) |
| The top line and the CLI say how many checks ran, not "ten" | yes (F6; changes the v0.1 wording once check 11 exists) |

**Not in v0.2, and not decided here:** a saved report, a re-check after updates and fixing for the owner. Each is listed under "Decisions for Mike" in the pull request that added this section; §7's "Not doing" stands until Mike decides. Checks of page content, speed, forms or email delivery stay out (they need a request, §6.2).

### v0.3 scope (written 2026-12-28, DECISIONS row 136)

Row 136 (Mike, 2026-12-28): "Plugin quality above all else. Notifications and external requests secondary." A live site that still tells search engines to stay away is the most damaging item on the list, and it shows only if the owner opens our screen. This is a v0.3 item, so the first release (0.1.0) is not held up. It is the one exception to §6.3.

| # | Item (id) | Shown when | Link to |
| --- | --- | --- | --- |
| n/a | Dashboard search-engines notice (`dashboard-noindex`) | the Dashboard screen (`index.php`) is open, `wp_get_environment_type()` is `production`, `blog_public` is `0`, the user can `manage_options`, and the user has not dismissed it in the last 30 days | Our screen |

- **What it says:** that the site is asking search engines to stay away, what to change (Settings → Reading, "Discourage search engines from indexing this site") and a link to our screen. Plain words, no alarm styling beyond a standard warning notice.
- **Where:** the Dashboard only. Never on another admin screen, the front end, the network admin, or in the admin bar, a widget or Site Health.
- **Never on staging or development**, where the setting is expected (§6.6). An environment type WordPress reports as production by default counts as production.
- **Dismissible for 30 days per user.** The dismissal is stored as user meta `perflaunch_dismissed_noindex_notice` (a timestamp), written only by the user's own click, with a nonce and capability check. The notice shows again after 30 days if the setting is still on. It is removed on uninstall (§14).
- **No request, nothing fixed:** it reads options and links, like every check (§6.1, §6.2). If the owner has ignored check 1 (§6.6), the notice does not show.

| Capability | In v0.3 |
| --- | --- |
| One Dashboard notice under the conditions above | yes |
| Dismiss for 30 days, per user | yes |
| A setting to turn the notice off | no (dismissing is enough) |

#### Visitor check (v0.3, DECISIONS row 136)

Row 136 again: the checks above read settings, so they cannot see what a visitor actually gets: a home page that errors, a page still marked noindex by a theme or SEO plugin (§11), or mixed content on an https site. The visitor check fetches the site's own pages, as a logged-out visitor, when the owner asks. It is the one exception to §6.2 and, for its stored result, to §6.4.

| # | Item (id) | Fix when | Link to |
| --- | --- | --- | --- |
| n/a | What a visitor sees (`visitor-check`) | for a checked page: the answer is not a 2xx status after redirects, or the page says noindex (a robots meta tag or an `X-Robots-Tag` header containing `noindex`), or on an `https` home address the page loads a script, style, image, frame, media or form address that starts with `http://` (mixed content) | The page itself, and for noindex Settings → Reading or "set by a theme or plugin, not by WordPress's setting" |

- **Which pages:** the home page (`home_url( '/' )`) and up to 5 published posts or pages the owner picks on our screen. A picked page is fetched only if its permalink starts with `home_url()`; anything else is skipped and said so. Nothing else is ever fetched.
- **How:** `wp_remote_get()`, logged out (no cookies or auth headers sent), a 10-second timeout per page, one page after another, WordPress's default redirect handling. Only the status, headers and body of the answer are read; the body is not stored.
- **When:** only when the owner presses "Check what a visitor sees" on our screen (a form post with a nonce and `manage_options`). Never on opening the screen, never in the CLI, never in the background, never on the front end.
- **What is stored:** the last result only, in option `perflaunch_visitor_check`, not autoloaded: the time it ran and, per page, its post id (0 for the home page), status code, noindex found (yes or no) and mixed content found (yes or no). The picked page ids are stored in the same option. No page content, address of a resource, header value or personal data is stored. Removed on uninstall (§14).
- **Showing it:** a section below the checks, "What a visitor sees", with the time of the last run, one line per page and its state, and the Check button. Opening the screen shows the stored result and sends nothing. Its result is not counted in the top line (F2), which stays about the checks that ran on load.
- **Environment (§6.6):** noindex on a `local`, `development` or `staging` site reads "Expected", as check 1 does. A page that cannot be reached (timeout, loopback refused, TLS error) reads "Could not check" with WordPress's error message, and is not counted as a fix.

| Capability | In v0.3 |
| --- | --- |
| Fetch the home page and up to 5 picked pages of the site's own, logged out, on the owner's press | yes |
| Status, noindex and mixed content per page, stored as the last result | yes |
| Run from the CLI, on a schedule, or after updates | no |
| Fetch any address that is not one of the site's own pages | no (§6.2) |

## 8. User flows and acceptance criteria
1. **Run the checklist (F1, F2)**
   - [ ] Given a fresh WordPress install, when an administrator opens Tools → Launch Checklist, then eleven rows show (check 11 reads "Not checked" without WooCommerce), each with a name, a state and, for a fix, a one-line cause and a link to the setting.
   - [ ] Given every check passes, then the top line reads "None of the eleven checks needs fixing", followed by "This list is not everything".
   - [ ] Given two checks need fixing, then the top line reads "2 things to fix" and the fixes are listed before the passes.
   - [ ] Given Performant Maintenance Mode is not installed, then check 10 reads "Not checked" and is not counted in the top line.
2. **A staging site (F3)**
   - [ ] Given `WP_ENVIRONMENT_TYPE` is `staging` and `blog_public` is `0`, then check 1 reads "Expected on a staging site" and does not count as a fix.
   - [ ] Given the type is `production` (or not set) and `blog_public` is `0`, then check 1 is a fix.
   - [ ] Given the type is `local` or `development`, then check 2 (http address) and check 9 (error display) are "expected"; given `staging` or `production`, they are fixes.
   - [ ] The screen says which environment type WordPress reports, and when none is set that it counts as production and how to set one.
3. **Ignore one (F4)**
   - [ ] Given a check needs fixing, when an administrator presses "Ignore this one", then it reads "Ignored" with "Stop ignoring" beside it, and the top line no longer counts it.
   - [ ] Given a check is ignored, when the plugin is updated or deactivated and activated, then it is still ignored.
   - [ ] Given an ignored check, when "Stop ignoring" is pressed, then it is checked again.
   - [ ] Given a request to ignore without the nonce, or without `manage_options`, then nothing is stored and the answer is 403.
   - [ ] Given a request to ignore an id that is not one of the registered checks, then nothing is stored.
4. **Each check, in isolation (one test each)**
   - [ ] Check 1: given `blog_public` is `1`, pass; `0`, fix.
   - [ ] Check 2: given `https://example.org`, pass; `http://example.org`, fix.
   - [ ] Check 3: given the tagline is "Just another WordPress site", fix; given the German default in a German site, fix; given empty or any other text, pass.
   - [ ] Check 4: given no site icon, fix; given one set, pass.
   - [ ] Check 5: given the untouched "Hello world!" post, fix; given it was edited, pass; given it is in the trash or a draft, pass; given the untouched "Sample Page", fix.
   - [ ] Check 6: given `admin@example.com`, fix; `noreply@client.com`, fix; `owner@client.com`, pass.
   - [ ] Check 7: given plain permalinks, fix; any other structure, pass.
   - [ ] Check 8: given only "Uncategorized", fix; given a second category, or the default renamed, pass.
   - [ ] Check 9: given `WP_DEBUG` on and `WP_DEBUG_DISPLAY` unset, fix; given `WP_DEBUG_DISPLAY` false or `WP_DEBUG` off, pass.
   - [ ] Check 10: given Maintenance Mode active and set to Maintenance or Coming soon, fix; set to Live, pass.
5. **The command line (F5)**
   - [ ] When `wp performant-launch check` runs, then it prints one line per check and exits 0 when none needs fixing, 1 when at least one does; `--format=json` prints the same as JSON.
6. **Empty, wrong, not allowed**
   - [ ] Without `manage_options`: no menu item, and the screen's address answers "not allowed".
   - [ ] On multisite, each site's screen checks that site and keeps its own ignore list; there is no network screen.
   - [ ] Given a check throws an error, then its row reads "Could not check" with the cause, and the other rows still show.

7. **WooCommerce Coming soon (F6, v0.2)**
   - [ ] Given WooCommerce is not active, then check 11 reads "Not checked" and is not counted in the top line.
   - [ ] Given WooCommerce is active and its Coming soon setting is off, then check 11 passes.
   - [ ] Given it is on and the environment type is `production` (or not set), then check 11 is a fix with a one-line cause and a link to WooCommerce's settings screen.
   - [ ] Given it is on and the type is `local`, `development` or `staging`, then check 11 reads "Expected" and does not count as a fix.
   - [ ] Given check 11 needs fixing and an administrator presses "Ignore this one", then it reads "Ignored" and the choice is kept like the other ten (flow 3).
   - [ ] Given check 11 exists and all checks pass, then the top line reads "None of the eleven checks needs fixing" followed by "This list is not everything", and the CLI prints eleven lines. The number in the words comes from the number of checks that ran.
   - [ ] Given WooCommerce's setting cannot be read, then the row reads "Could not check" with the cause and the others still show (flow 6).
   - [ ] Permission: without `manage_options`, nothing about check 11 is shown or answered (as flow 6).
8. **Checks added by other code (F7, v0.2)**
   - [ ] Given another plugin adds a check through `perflaunch_checks`, when an administrator opens the screen, then its row shows with its name, state, cause and link, and it counts in the top line like any other.
   - [ ] Given that check needs fixing, when "Ignore this one" is pressed, then its id is stored and it reads "Ignored"; given an id that no registered check has, then nothing is stored (flow 3 holds, with "one of the ten" read as "one of the registered checks").
   - [ ] Given a stored ignored id whose check is no longer registered, then no row shows, nothing is counted and the id stays stored; if the check returns it is still ignored.
   - [ ] Given an added check throws an error, or returns something that is not a `Result`, then its row reads "Could not check" and the other rows still show (flow 6).
   - [ ] Given an added check has the same id as an earlier one, then the earlier one is used and the added one is not shown; this is written in the developer docs, not on the screen.
   - [ ] Empty state: given no check is added, the screen is as in v0.1 plus check 11.
9. **What a visitor sees (v0.3, DECISIONS row 136)**
   - [ ] Given an administrator opens the screen, then no request is sent, and the section shows the last stored result or, if there is none, "Not checked yet" and the Check button.
   - [ ] Given the owner presses "Check what a visitor sees", then the home page and each picked page are fetched once, logged out, with a 10-second timeout, and each line reads pass or fix with the cause.
   - [ ] Given the home page answers 500 or 404, then it is a fix naming the status.
   - [ ] Given a page has `<meta name="robots" content="noindex">` or an `X-Robots-Tag: noindex` header on a production site, then it is a fix that says whether WordPress's setting (check 1) or something else set it; on `local`, `development` or `staging` it reads "Expected".
   - [ ] Given the home address is `https` and a page loads `http://` scripts, styles, images, frames or media, then it is a fix for mixed content; given the home address is `http`, mixed content is not checked.
   - [ ] Given a picked page's permalink does not start with `home_url()`, then it is not fetched and its line says so.
   - [ ] Given a page times out or the site refuses its own request, then its line reads "Could not check" with the cause, and the others still show.
   - [ ] Given the owner picks a sixth page, then it is refused; given a page id that is not a published post or page, then it is not stored.
   - [ ] Given a request to run the check or pick pages without the nonce, or without `manage_options`, then nothing is fetched or stored and the answer is 403.
   - [ ] Only the time, the page ids, status codes and the two yes-or-no answers are stored; no body, header or address of a resource is.

## 9. Design
- **Components** (CORE C8 and `Lifecycle` excluded): `Registry` (the list of checks, in order), `Result` (one check's answer: state, cause, link), `Environment` (reads `wp_get_environment_type()` and says which checks it changes), `Ignored` (the stored list), `Summary` (the top line from the results), `Checks\Noindex`, `Checks\Https`, `Checks\Tagline`, `Checks\SiteIcon`, `Checks\SampleContent`, `Checks\AdminEmail`, `Checks\Permalinks`, `Checks\DefaultCategory`, `Checks\DebugDisplay`, `Checks\Maintenance` (each one function and one test), `Admin\Screen`, `Admin\IgnoreAction`, `Admin\KeepDataAction` (the "keep data" checkbox), `Cli`.
- **Defaults come from WordPress, not from copies:** the tagline default and the default category slug are read from WordPress's own translated strings (`__( 'Just another WordPress site' )` and `_x( 'Uncategorized', 'Default category slug' )`); the developer confirms the exact strings in the first issue (§15.2).
- **Reading Maintenance Mode:** check 10 reads the option `perfmaint_settings` (key `mode`) if it exists, and does nothing else. It never requires that plugin, never calls its code. Open question §15.4.
- **No stored results, no cron, no REST.** The screen computes the answers when it loads.

| Setting / stored data | Where stored | Default | Removed on uninstall? |
| --- | --- | --- | --- |
| Ignored check ids | option `perflaunch_ignored`, not autoloaded | empty | yes, unless "keep data" |
| "Keep data" (Tools → Launch Checklist, under the table: "Keep the ignore list when this plugin is deleted") | option `perflaunch_keep_data`, `'1'` when ticked, not autoloaded; unticking deletes it; per site | unticked | yes, unless "keep data" |

- **Hooks:** filter `perflaunch_checks( $checks )` to add or remove a check (a check is a class with `id()`, `label()` and `run( Environment $env ): Result`); filter `perflaunch_result( $result, $id )`.
- **Admin UI:** Tools → Launch Checklist, one screen. Top: the line (F2), the environment type. Below: one row per check, fixes first. Each row: name, state, cause, a link, "Ignore this one". States: each of the five result states, "Could not check", ignored. No empty or loading state (nothing is fetched). Plain-words fix text; each fix has a Learn more link to the performantweb.com guide (design guidance 14).
- **Order of the answer:** `Registry` runs checks in the order above; `Environment` is read once per run; `Summary` counts `fix` only.

| Component (path) | Flows (§8) | Roles |
| --- | --- | --- |
| `src/Registry`, `src/Result`, `src/Summary` | 1, 6 | administrator |
| `src/Environment` | 2 | administrator |
| `src/Ignored`, `src/Admin/IgnoreAction` | 3, 6 | administrator, editor (denied) |
| `src/Admin/KeepDataAction`, `src/Lifecycle` | 6 | administrator, editor (denied) |
| `src/Checks/*` | 1, 2, 4 | administrator |
| `src/Admin/Screen` | 1, 2, 3, 6 | administrator, editor (denied) |
| `src/Cli` | 5 | shell |

### v0.2 components (written 2026-12-26)
- **New components** (one class per file; §9's list stays): `Checks\WooComingSoon` (check 11: one function, one test; reads WooCommerce's setting only and never calls its code; how it learns the plugin is active is §15.7) and `Check` (the interface a check implements: `id()`, `label()`, `run( Environment $env ): Result`, so `Registry` can refuse anything else from the filter).
- **Check 11 storage (§15.7):** reads option `woocommerce_coming_soon` (`'yes'` = on) and `woocommerce_store_pages_only` (`'yes'` = store pages only); active test is the key `woocommerce/woocommerce.php` in `active_plugins`, or in `active_sitewide_plugins` on multisite.
- **Changed components:** `Registry` validates what `perflaunch_checks` returns (drops entries that are not a `Check`, keeps the first of a repeated id, built-ins first); `Admin\IgnoreAction` accepts ids from `Registry` instead of a fixed list of ten; `Summary` and `Cli` take the count from the results; `Environment` says check 11 is "expected" on `local`, `development` and `staging`, a fix on `production`.
- **Stored data:** none new. Ids of added checks go in `perflaunch_ignored`; uninstall already removes it. No new personal data, so §13 and §14 stand.

| Component (path) | Flows (§8) | Roles |
| --- | --- | --- |
| `src/Checks/WooComingSoon` | 7 | administrator |
| `src/Check` | 8 | administrator |
| `src/Registry`, `src/Admin/IgnoreAction`, `src/Summary`, `src/Cli`, `src/Environment` (changed) | 7, 8 | administrator, editor (denied), shell |

### v0.3 components (written 2026-12-28, DECISIONS row 136)
- **New components** (one class per file; §9's list stays): `VisitorCheck` (fetches one of the site's own pages with `wp_remote_get()` and returns its status, noindex and mixed-content answers; refuses any address that does not start with `home_url()`), `VisitorPage` (reads one fetched answer: status, robots meta and `X-Robots-Tag`, `http://` resource addresses; no request of its own, so it is unit-tested on fixed HTML), `VisitorResult` (the stored last result: reads and writes `perflaunch_visitor_check`), `Admin\VisitorCheckAction` (the Check and pick-pages form posts: nonce, `manage_options`, at most 5 published ids), `Admin\VisitorSection` (prints the "What a visitor sees" section for `Screen`, so `Screen` stays under 300 lines). The Dashboard notice's own components are named in its build issue.
- **Changed components:** `Admin\Screen` shows the "What a visitor sees" section (through `Admin\VisitorSection`) from `VisitorResult` and sends nothing; `Lifecycle` removes `perflaunch_visitor_check` on uninstall unless "keep data" is ticked.

| Setting / stored data | Where stored | Default | Removed on uninstall? |
| --- | --- | --- | --- |
| Visitor check: picked page ids and the last result (time; per page: id, status, noindex yes/no, mixed content yes/no) | option `perflaunch_visitor_check`, not autoloaded; per site | empty | yes, unless "keep data" |
| Dashboard notice dismissal (§7 v0.3 scope) | user meta `perflaunch_dismissed_noindex_notice`: site id ⇒ time dismissed | none | yes, each site's entry unless that site ticked "keep data"; a row left empty is deleted |

| Component (path) | Flows (§8) | Roles |
| --- | --- | --- |
| `src/VisitorCheck`, `src/VisitorPage`, `src/VisitorResult` | 9 | administrator |
| `src/Admin/VisitorCheckAction` | 9 | administrator, editor (denied) |
| `src/Admin/VisitorSection` | 9 | administrator |
| `src/Admin/Screen`, `src/Lifecycle` (changed) | 9 | administrator |

## 10. Performance budget

| Context | Budget | How measured |
| --- | --- | --- |
| Front-end page (active vs inactive) | +0 queries, 0 bytes of our code | PR gate (QUALITY.md §5) |
| Our admin screen | at most 4 queries of our own (the posts check, the category check, the two options not already loaded) and no outside request; time recorded, judged nightly | PHPUnit; nightly |
| The CLI command | no outside request; same queries as the screen | PHPUnit |
| Background work | none | PHPUnit: no scheduled event is registered |

**v0.2 budget (F6, F7):**

| Context | Budget | How measured |
| --- | --- | --- |
| Front-end page | +0 queries, 0 bytes of our code (check 11 runs only on the screen and in the CLI) | PR gate |
| Our admin screen with check 11 | the v0.1 budget plus at most 1 query of our own (WooCommerce's option, if not already loaded) and no outside request; added checks' own time is recorded nightly, not budgeted | PHPUnit; nightly |
| Background work | none | PHPUnit |

**v0.3 budget (visitor check):**

| Context | Budget | How measured |
| --- | --- | --- |
| Front-end page | +0 queries, 0 bytes of our code | PR gate |
| Our admin screen, opened | the v0.2 budget plus at most 1 query of our own (`perflaunch_visitor_check`, not autoloaded) and no request of any kind | PHPUnit |
| Pressing Check | at most 6 requests, all to `home_url()` pages, each with a 10-second timeout; at most 2 queries of our own (read and write the option) | PHPUnit |
| The CLI command, background work | no request; none | PHPUnit |

## 11. Compatibility
- Versions: `research/PRODUCTION_PROFILE.md` floors and matrix.
- Runs alongside: any SEO plugin (check 1 reads WordPress's setting only; it does not read a page's noindex tag, so a plugin that overrides it is not seen: stated on the screen), Performant Maintenance Mode (check 10), caching and security plugins (we send no request; from v0.3 the visitor check fetches the site's own pages only when the owner presses Check, and a security plugin or host that blocks loopback requests gives "Could not check", not a fix).
- Multisite: supported per site, no network screen.
- Block editor, classic editor, shortcodes, widgets: not used.
- WooCommerce: not required. Check 11 reads WooCommerce's Coming soon options when WooCommerce is active, and never calls its code.
- Site icon: block and classic themes both use `has_site_icon()`; the link goes to the Site Editor or the Customizer, whichever the theme has.

## 12. Tests that prove it

| Pain # / flow # | Test (type, file) | Passes when |
| --- | --- | --- |
| Flow 4, R3 | `tests/phpunit/Checks/*Test.php`, one per check | Each line of flow 4 holds |
| Flow 1, R4 | `tests/phpunit/SummaryTest.php`, `tests/e2e/screen.spec.ts` | The top line wording and counts, including "Not checked" |
| Flow 2, R2 | `tests/phpunit/EnvironmentTest.php` | Each environment type gives the states in flow 2 |
| Flow 3 | `tests/phpunit/IgnoredTest.php`, `tests/e2e/ignore.spec.ts` | Ignore, stop ignoring, kept across deactivate; nonce, capability, unknown id refused |
| Flow 5 | `tests/phpunit/CliTest.php` | Exit codes and JSON |
| Flow 6 | `tests/phpunit/ErrorIsolationTest.php`, `tests/e2e/capability.spec.ts` | One failing check does not hide the others; editor is refused |
| §6.1 | `tests/phpunit/ReadOnlyTest.php` | Options (except ours) and posts identical before and after a run |
| §6.2 | `tests/phpunit/NoRequestsTest.php` | `pre_http_request` is never reached by the checks, the screen or the CLI (still true in v0.3: only the visitor check's Check action may reach it) |
| §6.3, §6.4, §6.7 | `tests/phpunit/NoExtrasTest.php` | Apart from the v0.3 Dashboard notice, no `admin_notices`, admin-bar, dashboard-widget, Site Health or cron hook is added by us; no link out of the screen except Learn more and support |
| §6.3 exception (v0.3) | `tests/phpunit/DashboardNoticeTest.php`, `tests/e2e/dashboard-notice.spec.ts` | Shown on the Dashboard only, on production with `blog_public` 0, to `manage_options` users; not on staging, development, other screens or the front end; not when check 1 is ignored; dismiss lasts 30 days per user and is refused without nonce or capability; it shows again after 30 days |
| §6.4 | the front-end query budget in `bin/check` | +0 |
| Flow 7 (v0.2) | `tests/phpunit/Checks/WooComingSoonTest.php`, `tests/phpunit/EnvironmentTest.php`, `tests/phpunit/SummaryTest.php` | Each line of flow 7 holds, including the word for the count and "Not checked" without WooCommerce |
| Flow 8 (v0.2) | `tests/phpunit/RegistryTest.php`, `tests/phpunit/IgnoredTest.php`, `tests/phpunit/ErrorIsolationTest.php`, `tests/e2e/custom-check.spec.ts` | Added checks show, count and ignore; unknown ids refused; stale ids kept; bad return values and repeated ids handled |
| §6.1, §6.2 (v0.2) | `tests/phpunit/ReadOnlyTest.php`, `tests/phpunit/NoRequestsTest.php` | Both still hold with check 11 and a sample added check |
| Flow 9 (v0.3), §6.2 exception | `tests/phpunit/VisitorPageTest.php` | On fixed answers: 2xx passes, 404 and 500 are fixes; robots meta and `X-Robots-Tag` noindex found, in any case and attribute order; `http://` script, style, image, frame and media addresses found on an https home, ignored on an http home, and plain `http://` links (`<a href>`) not counted |
| Flow 9 (v0.3), §6.2 exception | `tests/phpunit/VisitorCheckTest.php` | With `pre_http_request` answering: only `home_url()` addresses are requested, at most 6, logged out (no cookie or authorization header), timeout 10; an address outside `home_url()` is never requested; a `WP_Error` gives "Could not check"; noindex is "Expected" on staging |
| Flow 9 (v0.3) | `tests/phpunit/Admin/VisitorCheckActionTest.php`, `tests/phpunit/VisitorResultTest.php` | Nonce and capability refused with 403 and nothing fetched; a sixth page and unpublished ids refused; only the listed fields are stored; the option is not autoloaded and is removed on uninstall unless "keep data" |
| Flow 9 (v0.3), §6.2, §6.4 | `tests/phpunit/NoRequestsTest.php`, `tests/e2e/visitor-check.spec.ts`, `tests/e2e/org/no-outbound.spec.ts` | Opening the screen and the CLI send no request; pressing Check sends requests only to the site's own address and none off site; the stored result shows after a reload without a new request |

Edge cases to test: site language other than English (tagline and category); the sample post edited and then restored; a site in a subfolder; `WP_ENVIRONMENT_TYPE` set to an unknown word (WordPress falls back to production); an admin email in capitals; multisite with the plugin active on one site; right-to-left; keyboard only and axe in light and dark.

## 13. Privacy, security and outside connections
- **Outside connections: none.** No check makes a request. From v0.3 the visitor check requests the site's own `home_url()` pages, logged out, only when the owner presses Check (§6.2); nothing goes to any other address, and nothing about the site or its users leaves it.
- **Visitor check data:** the requests carry no cookie, nonce or login, so they see what any visitor sees and carry no personal data. The stored result holds page ids, status codes and two yes-or-no answers, no personal data; no exporter or eraser needed. The fetched bodies and headers are read in memory and not stored or logged.
- Personal data: the admin email is read and shown on the screen only to the administrator and is never stored or sent. The ignore list holds check ids, no personal data. No exporter or eraser needed.
- **Dashboard notice dismissal (v0.3):** a per-user timestamp in user meta `perflaunch_dismissed_noindex_notice`, a screen preference like WordPress's own dismissed pointers, never sent anywhere; removed on uninstall (§14). No exporter or eraser: it is a screen preference, not data about the person (provisional, planner 2026-12-28; Mike reviews it at the release gate, DECISIONS row 111 (5)).
- The ignore action needs `manage_options` and a nonce, accepts only the registered check ids, and is a normal form post that works without JavaScript. All output is escaped; the cause text for check 6 shows the email through `esc_html`.
- The Copy diagnostics block (C8) omits the admin email.

## 14. Install, upgrade, deactivate, uninstall
Activation changes nothing for visitors and shows nothing (the v0.3 Dashboard notice appears only when its conditions hold). Deactivation loses nothing. Uninstall removes `perflaunch_ignored`, `perflaunch_keep_data` and (from v0.3) the user meta `perflaunch_dismissed_noindex_notice` and the option `perflaunch_visitor_check` unless "keep data" is ticked; on multisite each site's own choice applies to that site. No upgrade path exists yet (first release).

## 15. Open questions
1. Which of the ten checks WordPress's Site Health already covers, line by line. Does not change the plan: Site Health shows no per-check ignore and nothing about sample content (research, not checked). *(The developer, in the first issue; any overlap is noted in the readme.)*
2. The exact translated strings WordPress uses for the default tagline and the default category slug, and where they are in core for 6.8 and later. *(The developer.)*
3. WooCommerce's own Coming soon setting is a launch trap for stores; it is not in the research's ten. Whether and how to check it. *(Answered: check 11 in v0.2, see 7 below.)*
4. How check 10 learns Maintenance Mode's state: reading its option couples us to its storage. A small public function in Maintenance Mode would be better. *(The developer, with the Maintenance Mode repo's owner.)*
5. Which "placeholder" admin emails matter in real installers (hosting panels, local dev tools); the list in check 6 is a starting point. *(The developer, from installers' documentation.)*
6. *(v0.2)* Whether check 11 should treat `local` and `development` as "expected" as well as `staging`. Written as expected on all three, mirroring checks 1, 2 and 9. *(Mike, at approval.)*
7. *(v0.2)* Where WooCommerce stores its Coming soon setting, how to tell WooCommerce is active without calling its code, and from which WooCommerce version the setting exists. Nothing about this is in the research, so none of it is written here. Check 11 was not built until this was read from WooCommerce's own documentation (answered below). *(The developer, in the first issue for F6; same coupling concern as §15.4. Answers §15.3.)*
   **Answered (2026-12-27)** from WooCommerce's own source at tag 11.4.1 (the release zip, `plugins/woocommerce/`); the older-version checks used tags 9.2.0, 9.3.0, 9.5.0 and 9.6.0.
   1. **Option.** `woocommerce_coming_soon` holds `'yes'` or `'no'`; `woocommerce_store_pages_only` holds `'yes'` or `'no'` ([LaunchYourStore.php L40–42](https://github.com/woocommerce/woocommerce/blob/11.4.1/plugins/woocommerce/src/Admin/Features/LaunchYourStore.php#L40-L42), [ComingSoonHelper.php L14–30](https://github.com/woocommerce/woocommerce/blob/11.4.1/plugins/woocommerce/src/Internal/ComingSoon/ComingSoonHelper.php#L14-L30)). Both are read with `get_option()` and no autoload argument. WooCommerce's comment says the first is auto-loaded ([class-wc-install.php L906](https://github.com/woocommerce/woocommerce/blob/11.4.1/plugins/woocommerce/includes/class-wc-install.php#L906)); the autoload default is WordPress core's and was not read here. Modes: `coming_soon` `no` = live; `yes` with store-pages-only not `yes` = whole site coming soon; `yes` with store-pages-only `yes` = store pages only. Per the planner's decision, both coming-soon modes count as "on" for check 11.
   2. **Active test.** WooCommerce identifies itself by the plugin path `woocommerce/woocommerce.php` ([wc-core-functions.php L2355](https://github.com/woocommerce/woocommerce/blob/11.4.1/plugins/woocommerce/includes/wc-core-functions.php#L2355)). Its own code reads `active_plugins` ([class-wc-helper-updater.php L1143](https://github.com/woocommerce/woocommerce/blob/11.4.1/plugins/woocommerce/includes/admin/helper/class-wc-helper-updater.php#L1143)) and, for network activation, `active_sitewide_plugins` with `get_site_option()` ([class-wc-rest-system-status-v2-controller.php L1376–1379](https://github.com/woocommerce/woocommerce/blob/11.4.1/plugins/woocommerce/includes/rest-api/Controllers/Version2/class-wc-rest-system-status-v2-controller.php#L1376-L1379)). Check for the key `woocommerce/woocommerce.php` in either list, without calling WooCommerce's code.
   3. **First version.** The option first appears in **9.3.0**, which adds `'no'` for existing shops ([wc-update-functions.php L2824–2825](https://github.com/woocommerce/woocommerce/blob/9.3.0/plugins/woocommerce/includes/wc-update-functions.php#L2824-L2825)) and for new shops ([class-wc-install.php L1001–1002](https://github.com/woocommerce/woocommerce/blob/9.3.0/plugins/woocommerce/includes/class-wc-install.php#L1001-L1002)). It is absent in 9.2.0 (checked in the two files above). Before it is saved, `get_option()` returns `false`, which `is_site_live()` treats as live. The new-shop default changed to `'yes'` for both options between 9.5.0 (no `'yes'` default found) and [9.6.0](https://github.com/woocommerce/woocommerce/blob/9.6.0/plugins/woocommerce/includes/class-wc-install.php), and is `'yes'` at 11.4.1 ([class-wc-install.php L1344–1347](https://github.com/woocommerce/woocommerce/blob/11.4.1/plugins/woocommerce/includes/class-wc-install.php#L1344-L1347)).
   4. **Settings tab (the fix link).** The link `admin.php?page=wc-settings&tab=site-visibility` opens WooCommerce's Site visibility tab. Its id is `site-visibility` ([class-wc-settings-site-visibility.php L26](https://github.com/woocommerce/woocommerce/blob/11.4.1/plugins/woocommerce/includes/admin/settings/class-wc-settings-site-visibility.php#L26)), registered in the settings page list ([class-wc-admin-settings.php L60](https://github.com/woocommerce/woocommerce/blob/11.4.1/plugins/woocommerce/includes/admin/class-wc-admin-settings.php#L60)). The registration is absent at 8.8.0 and present at 8.9.0 ([class-wc-admin-settings.php L61](https://github.com/woocommerce/woocommerce/blob/8.9.0/plugins/woocommerce/includes/admin/class-wc-admin-settings.php#L61)); versions between 8.8.0 and 8.9.0 were not read. Check 11's fix link is shown only when Coming soon is on, which needs 9.3.0 or later (§15.7.3), so the tab is present for every version that shows the link.
8. *(v0.2)* Whether an added check's link may point outside our own admin pages. Written as: our own admin pages and the site's other admin pages only, so the §12 "no link out of the screen" test still holds. *(The developer.)*
9. *(v0.3)* Visitor check on local sites with a self-signed certificate: whether to keep WordPress's default `sslverify` (the page reads "Could not check" with the TLS error) or turn it off for the site's own address on `local` and `development`. Written as WordPress's default. *(The developer, in the build issue.)*
10. *(v0.3)* Six pages at 10 seconds each can exceed a host's PHP time limit. Written as: pages are fetched one after another and each finished page is shown; whether to stop early when time runs short is left to the build issue. *(The developer.)*

## 16. Sources
- Plugin directory API, searches "launch checklist", "pre launch checklist", "go live checklist", "site launch", "search engine visibility discourage": https://api.wordpress.org/plugins/info/1.2/, 2026-12-25.
- `wp_get_environment_type()`: https://developer.wordpress.org/reference/functions/wp_get_environment_type/, 2026-12-25 (as cited by the research).
- Competitor pages linked in §4, 2026-12-25.
