# Rolling back Performant Launch Checklist

This page says how to go back to an earlier version, and what the plugin leaves behind in the database when it is deactivated or deleted. Each claim is checked against the code named in brackets.

## Before you start

- **Version 0.1.0 is the first release.** There is no earlier version to go back to. To undo it, deactivate and delete the plugin (see "What each step does" below).
- **To go back to an older release**, you need that release's zip file. Keep a copy of the zip of the version you run before you upgrade.
- **Deleting the plugin removes its stored data** on that site, unless you tick "Keep the ignore list when this plugin is deleted" first (see below). If you may reinstall later, tick it before you delete.

## Going back to a previous version

1. Deactivate the plugin in Plugins. Deactivation loses nothing; your ignore list stays.
2. Go to Plugins → Add New → Upload Plugin, choose the older zip, and select "Replace current with uploaded".
3. Activate the plugin again. Your ignore list is still there, because the data is kept until the plugin is deleted.
4. Check the version shown in the plugin's row on the Plugins screen.

If the older version does not work, deactivate it and upload the newer zip again. The two options described below are the only stored data, so going back and forth does not lose the ignore list.

## What each step does

| Step | What happens on the site | What happens to stored data |
| --- | --- | --- |
| Activate | Nothing is shown and nothing changes for visitors. | None written. [`Lifecycle::activate()`, `src/Lifecycle.php`] |
| Deactivate | The Tools screen, the WP-CLI command and the form handlers stop. Nothing runs on any page. No scheduled event exists to clear. | None removed. [`Lifecycle::deactivate()`, `src/Lifecycle.php`; `Plugin::boot()`, `src/Plugin.php`] |
| Reactivate | Checks work again. | An ignored check is still ignored. [`Ignored`, `src/Ignored.php`] |
| Delete | Uninstall runs and removes the data listed below, on each site, unless that site ticked "Keep the ignore list". On multisite every site is visited. | See the next section. [`uninstall.php`; `Lifecycle::uninstall()`, `src/Lifecycle.php`] |

## What the plugin stores

The plugin stores two options per site. Neither is autoloaded. Nothing else is stored.

| Option | Holds | Written by | Removed on delete |
| --- | --- | --- | --- |
| `perflaunch_ignored` | The ids of checks you chose to ignore. No personal data. | "Ignore this one" and "Stop ignoring" [`Ignored::save()`, `src/Ignored.php`] | Yes, unless "keep data" is ticked |
| `perflaunch_keep_data` | `1` when "Keep the ignore list when this plugin is deleted" is ticked on that site. | The checkbox on Tools → Launch Checklist [`KeepDataAction`, `src/Admin/KeepDataAction.php`] | Yes, unless "keep data" is ticked; unticking it deletes the option |

The plugin creates no database tables, no post or user meta, no transients, no scheduled events and no files. The checks only read WordPress's settings and posts; they never write to them and never send a request. [`src/Checks/`; `tests/phpunit/ReadOnlyTest.php`, `tests/phpunit/NoRequestsTest.php`]

## Deleting the plugin

- **Default (box unticked):** deleting removes both options on every site where it is installed. The ignore list is gone, and reinstalling starts with every check active.
- **Box ticked on a site:** deleting leaves `perflaunch_ignored` and `perflaunch_keep_data` on that site. A later reinstall finds the ignore list and the ticked box again. The `perflaunch_keep_data` option is kept too, so the box stays ticked.
- **Multisite:** each site decides for itself, and the choice made on one site does not change another.

To remove the kept data later, reinstall the plugin on that site, untick the box, and delete the plugin again. Or delete the two options with WP-CLI: `wp option delete perflaunch_ignored` and `wp option delete perflaunch_keep_data` on each site.

## For the release manager

Before a release is taken back, check these in the code on the release tag:

- `uninstall.php` loads `Lifecycle` and calls `Lifecycle::uninstall()`; the only option names are in `Lifecycle::OPTIONS`.
- `Lifecycle::activate()` and `Lifecycle::deactivate()` are empty, so no option, notice, redirect or scheduled event is added or removed by either.
- No `wp_schedule_event`, `set_transient`, `update_post_meta`, `update_user_meta`, `dbDelta` or `CREATE TABLE` appears under `src/` or in the main file. The only writes are the two `update_option` calls listed above, both with autoload `false`.
