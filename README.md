# Quick Mailbox Sync for FreeScout

Fetch incoming mail for one FreeScout mailbox on demand. When an administrator clicks **Sync Now**, FreeScout starts checking that IMAP mailbox immediately if the mail fetcher is free. If a scheduled or manual fetch is already running, the module queues the request and shows its status.

Created by **Soyket Chowdhury** ([@soyket](https://github.com/soyket)).

## Requirements

- FreeScout 1.8.131 or later on a single server, with automatic email fetching already working through the built-in scheduler.
- An active IMAP mailbox and a FreeScout administrator account.
- A writable FreeScout `storage/app` directory and PHP file locking (`flock`).
- A valid module symlink. FreeScout can create it during activation if PHP has permission. On restricted hosting, use the one-time setup below.

## Install

1. Download the repository source and copy the **inner** `QuickMailboxSync/` directory to `Modules/` in your FreeScout installation. If you have a packaged install ZIP, extract it into `Modules/`. Either way, confirm you have `Modules/QuickMailboxSync/module.json` directly under that path.
2. If PHP on your host can create symlinks, FreeScout will do that during activation. If `symlink()` is disabled, run this from the FreeScout root over SSH, or ask your host to create the link before you activate the module:

   ```sh
   test -f Modules/QuickMailboxSync/Public/index.html &&
     ln -s ../../Modules/QuickMailboxSync/Public public/modules/quickmailboxsync
   ```

   Verify the restricted-host setup:

   ```sh
   test -L public/modules/quickmailboxsync &&
     test -f public/modules/quickmailboxsync/index.html &&
     ls -ld public/modules/quickmailboxsync
   ```

   The command creates a link only if the destination is free. If a file or directory already occupies that path, inspect it before making changes.

3. Go to **Manage → Modules** and activate **Quick Mailbox Sync**. Activation runs the database migration. If the sync page says the migration is pending, use **Manage → System → Tools → Migrate DB**.

## Use it

1. Open an active IMAP mailbox as a FreeScout administrator.
2. Select **Mailbox Settings → Sync Mailbox**, then click **Sync Now**.
3. The status appears above the button. If the request is queued, use **Try Now** to retry or **Refresh Status** after the next scheduler tick.

**Mailbox checked** means the fetcher checked IMAP successfully. It may find zero new messages. To verify the setup, send an unread test email to that mailbox, click **Sync Now**, then look for the message in FreeScout.

The module reuses FreeScout's native email importer, the installation's unread/all-eligible policy, and the native command's three-day lookback. It coordinates with FreeScout's scheduled fetch on the same server and leaves the automatic fetch schedule in place. Requests for the same mailbox are deduplicated while pending or running.

## Update

Deactivate **Quick Mailbox Sync**, replace the files inside `Modules/QuickMailboxSync/`, and reactivate it. A valid existing symlink can be reused. Existing request status is kept in the module's database table.

## Troubleshooting

| Symptom | What to check |
| --- | --- |
| **Sync Mailbox** is missing | Sign in as an administrator and confirm the mailbox is active and uses IMAP. |
| Activation reports a symlink error | Check that `public/modules/quickmailboxsync` resolves to `Modules/QuickMailboxSync/Public`. On restricted hosting, create the link before activating. |
| The menu opens the inbox instead of a sync page | Upgrade to v1.1.2 or later. The current sync route is `/quick-mailbox-sync/{mailbox_id}` under your FreeScout base path. |
| The browser blocks an HTTP request on an HTTPS page | Use v1.1.3 or later. Confirm the module version, reload the page, and check that FreeScout's `APP_URL` uses the public HTTPS URL, including any subdirectory. Clear the FreeScout cache after changing it. |
| A request stays queued | Confirm the scheduler is running and that the web and scheduler users can access the lock under `storage/app`. Check whether another fetch is still in progress. |
| A fetch reports an error | Check the app and email fetching logs under **Manage → System → Logs**. Share redacted errors if you open a public issue. |

## Build the install ZIP

Run `./scripts/build-release.sh` from your checkout. The script needs `zip` and writes `dist/quick-mailbox-sync.zip` with the required `QuickMailboxSync/` top-level directory.

## License

GNU Affero General Public License v3.0 only. See [LICENSE](LICENSE).
