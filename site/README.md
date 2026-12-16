# Event Lab

[Open the JEvents demo](https://jevents.leading.name/) · [JEvents](https://www.jevents.net/) · [Playground](https://github.com/joomengine/playground)

1. Start in the JEvents administrator event list. Open **Joomla workshop** to inspect its weekly schedule.
2. Select **Site** to see the month calendar. Open a Tuesday workshop or a Saturday **Photo walk** for the time and location.
3. Select **Reset** to discard your browser's local changes and reopen the original demo.

The [recipe](deploys/jevents.json) uses the [verified JEvents 3.7.3 ZIP](packages/89aec9d5283d912b3f1f39c8bc76a53308b4e57c6b87c934f337c4163b8e07fb.zip) recovered from the last successful publication. The [original download](https://www.jevents.net/newupdates/download/pkg_jevents_3.7.3.zip) returned different bytes. The archived installer keeps the original SHA-256 and remains available if the demo domain changes.

The monthly calendar is the Joomla home page. The small [sample installer](installer/script.php) adds two editable series with 104 occurrences each, starting in the month the snapshot is built. It runs only in a new, single-user CLI build with an empty JEvents calendar. It also moves the site menu into the header, unpublishes the site login form and copies [the calendar stylesheet](installer/user.css) to Cassiopeia. Run `bash site/installer/build.sh` after changing the installer or its CSS and copy the printed SHA-256 into the second extension entry.

The [branding and toolbar settings](playground.json) and [theme](theme.css) live entirely under `site/` so the engine can receive upstream updates. The calendar icon comes from the JEvents package and the animated loader from Joomla. This is an independent demo.

## Local preview

![Administrator on a fresh launch](screenshots/admin.png)

![Public home page after selecting Site](screenshots/site.png)

## Publish this fork

1. Keep the changes on `main` inside `site/`. Leave the root README and upstream workflows unchanged.
2. Set **Settings → Pages → Source** to **GitHub Actions**. Set the custom domain and wait for **Enforce HTTPS**. Keep Actions disabled until the domain is ready.
3. Use the organisation variable `PLAYGROUND_FORK_PAGES=true`. Check that the [published engine](https://playground.joomengine.org/src/site-features.mjs) includes the `immediate` and `toolbarReset` settings from [Playground #36](https://github.com/joomengine/playground/pull/36).
4. Enable **Publish fork playground**. Choose **Run workflow** on `main` for the first deployment. Open the URL under **Settings → Pages** after both jobs pass.

The four-hour publishing check picks up new Playground engines. Visitors keep their local data until they confirm a reset.

## Keep this demo current

[site/updates.json](updates.json) opts this demo into updates. [site/acceptance.json](acceptance.json) sets the browser checks. With `PLAYGROUND_FORK_PAGES=true`, enable **Refresh fork extensions** and **Sync fork with Playground** once those upstream workflows reach your fork.

The validated baseline is in [packages/](packages/). Builds check the SHA-256 of each archived ZIP and reuse matching demo ZIPs in `site/installer/`. Refresh runs check the JEvents installer’s Joomla update feed daily for stable updates. A temporary checkout must restore the demo, show **Joomla workshop** in Admin and **Events Calendar** on Site, then return to Admin after Reset. Only passing changes reach `main` and trigger publication. A failed candidate leaves the working version in place.

With `"sync": true`, the fork checks upstream `main` every four hours and preserves `site/`. Set `PLAYGROUND_FORK_SYNC=false` to stop scheduled merges. For workflow changes, sync manually or supply the `PLAYGROUND_SYNC_TOKEN` secret with Contents and Workflows write access.

[How to customise the site folder](https://github.com/joomengine/playground/blob/main/docs/fork-playground.md)
