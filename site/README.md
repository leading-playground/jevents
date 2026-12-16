# Event Lab

[Open the JEvents demo](https://jevents.leading.name/) · [JEvents](https://www.jevents.net/) · [Playground](https://github.com/joomengine/playground)

1. Start in the JEvents administrator event list. Open **Joomla workshop** to inspect its weekly schedule.
2. Select **Site** to see the month calendar. Open a Tuesday workshop or a Saturday **Photo walk** for the time and location.
3. Select **Reset** to discard your browser's local changes and reopen the original demo.

The [recipe](deploys/jevents.json) reuses the [verified JEvents 3.7.3 ZIP](https://jevents.leading.name/assets/packages/89aec9d5283d912b3f1f39c8bc76a53308b4e57c6b87c934f337c4163b8e07fb.zip) from the last successful publication. The [original download](https://www.jevents.net/newupdates/download/pkg_jevents_3.7.3.zip) returned different bytes. Every build checks the original SHA-256 and publishes the verified ZIP at the same path. Keep a separate copy before taking the demo offline or changing its domain.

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

The four-hour check picks up a newly published Playground engine. The demo's installer versions stay pinned. To update an extension, verify the latest stable Joomla 6 package, replace the URL and SHA-256 together, and test the administrator and public pages with the compatibility plugin off. Existing local data stays in the browser until you confirm a reset.

[How to customise the site folder](https://github.com/joomengine/playground/blob/main/docs/fork-playground.md)
