# RLC Advocates LLP: File Tracker

Physical file tracking for RLC Advocates LLP. Every file carries a QR label. Anyone signed in can scan it with their phone camera, and the file moves into their custody at once, with a full movement history. Search shows exactly where any file is right now: whose desk, which floor, which extension, or which shelf.

Matter details (file number, client, matter, advocate, status) come from Wakili CMS. Custody and location are owned by this system.

## Stack

| | |
|---|---|
| Language | PHP 8.1+ (no framework, no Composer, no build step) |
| Database | MySQL 5.7+ / MariaDB 10.3+ |
| Front end | Plain CSS and JavaScript. QR generation and camera scanning load from cdnjs. |
| Hosting | Any cPanel account. Upload and run the installer. |

PHP was chosen because it runs on any cPanel host with nothing to compile or keep running. Pages load in milliseconds, and the whole app fits in one folder you can back up with a single zip.

## Features

**Custody**
- **Scan to take.** A file's QR label encodes `https://<app>/s/<token>`. Point any phone camera at it. If you are signed in, the file moves to you immediately and you get an **Undo** button (5 minutes by default). If you are signed out, you sign in and the scan completes.
- **In-app scanner** (`/scan`) for registry desks. It works with a laptop or phone camera, or a USB/Bluetooth barcode gun. Three modes: *Take custody*, *Check in* (bulk returns) and *Just look up*. Each scan beeps, vibrates, flashes, and is logged in a running list.
- **Hand over** a file to a colleague (they are notified), or **check in** to the registry, archive, strong room or court.
- **Overdue** flags when a file is out longer than the set number of days (7 by default).
- **Unguessable labels.** Tokens are random, so labels cannot be forged by guessing. A lost label can be replaced, which kills the old one.
- **Multi-volume files** are tracked per volume, each with its own label.

**Finding files faster**
- **Command palette.** Press `Ctrl K` or `/` anywhere, or tap Search on mobile. Instant results show *where the file is* (person, desk, extension, or shelf) and how long it has been there. It tolerates file-number formatting: `83/1/FW`, `831FW` and `83 1 fw` all match.
- **Filters:** status, advocate, holder, in registry, checked out, overdue, with me. Exact file-number matches rank first.
- **People directory.** Each person's desk location and extension, plus how many files they hold.
- **Request a file.** The holder (or the registry, if it is shelved) is notified. You are told every time it moves. *Nudge* sends a reminder, at most once an hour.
- **Watch a file** to be notified whenever it moves.
- **Dashboard.** Files with you, people waiting on files you hold, 14-day activity, who holds the most, and recent movements.

**Registry**
- **Label printing:** A4 sheets (3 x 8, 70 x 37 mm, with a "skip used labels" option) or a label printer (62 x 29 mm). Filter to files that have never been labelled.
- **Reports:** overdue files, files by status and practice area, who holds files, and open files untouched for 6 months or more. CSV export of files and movements.
- **Audit log** of every sign-in, edit, permission change, import and export.

**Roles and permissions**

| Role | Default access |
|---|---|
| Super Admin | Everything. The only role that can change roles or permissions. |
| Admin | Everything except the roles and permissions screen. Can invite people (they join as Read Only), edit them and email them reset links. Cannot change roles. |
| Registrar | Open and edit files, issue and receive files, override custody, desk mode, labels, reports, Wakili import. |
| Secretary | Scan, hand over, return, request, print labels, see movement history. |
| Advocate | Search, scan, hand over files they hold, return, request, report missing. |
| Holding Over | Holding-over advocates. Same access as Advocate by default, adjustable separately. |
| Pupil | Pupils. Same access as Advocate by default, adjustable separately (e.g. remove hand-over). |
| Read Only | View files, their whereabouts and the staff directory. Cannot scan, move, request or change anything. New people invited by an Admin start here until the Super Admin assigns their role. |

The Super Admin sets anyone's role from their profile (**People**, then the edit button).

The Super Admin can adjust any role at **Roles & permissions** (23 permissions across 9 groups). The Super Admin role is locked to full access. The last Super Admin cannot demote themselves.

**Accounts and sign-in**
- **Invitations, not shared passwords.** The Super Admin or an Admin adds a person (name, email, department, desk, extension; the Super Admin also picks the role). The person receives an email, clicks the link to confirm the address is theirs, and chooses their own password. Nobody else ever sees it.
- Invitation links last 72 hours and work once. Until then the person shows under **People, Waiting to join**, with **Resend** and **Cancel**. They cannot sign in, and they are not offered in hand-over lists.
- **Forgot password?** on the sign-in page emails a 30-minute reset link. The page gives the same answer for any email, so it cannot be used to discover who works at the firm. Admins can also email someone a reset link from their profile. Admins never see or set passwords.
- **Super Admins live in `config/config.php`**, not in the code or the database. Listed addresses are always Super Admin: they cannot be demoted or deactivated in the app, and the role is restored automatically if anyone changes it in the database. To hand over, edit that list on the server. List at least two people.
- **First Super Admin.** After install, open `/setup`, enter a listed email and your name, and a setup link is sent to that inbox only. Any other address gets the same on-screen message and no email. The setup page closes once a listed Super Admin has a password.
- Only a SHA-256 hash of each emailed link is stored, so a copy of the database does not contain working links.

**Other details**
- Light and dark themes (dark uses `#0D1D1F`), remembered per user.
- Fully responsive. On phones, a bottom tab bar has a large orange Scan button. It can be installed to the home screen as an app (PWA manifest).
- Security: CSRF tokens on every form, prepared statements throughout, bcrypt passwords, login rate limiting, session-fixation protection, secure cookies, clickjacking headers, confidential files hidden from roles without access.
- House style: dates as 20 October 2026, British English, RLC Advocates LLP brand colours and logos.

## Install on cPanel

1. **Create a subdomain**, e.g. `files.rlcadvocates.co.ke`, with its document root set to `file-tracker/public`. This keeps `app/`, `config/` and `storage/` out of web reach. If you must upload into `public_html`, the root `.htaccess` blocks those folders and routes into `public/`.
2. **Select PHP 8.1 or newer** under *MultiPHP Manager*. Enable the `pdo_mysql`, `curl`, `zip`, `dom` and `mbstring` extensions (usually on by default).
3. **Create a MySQL database and user** under *MySQL Databases*. Give the user all privileges on the database.
4. **Upload** the `file-tracker` folder (zip it, upload with File Manager, then extract).
5. **Set up Microsoft 365 email first** (next section), so you have the tenant ID, client ID and secret ready.
6. **Run the installer:** open `https://files.rlcadvocates.co.ke/install.php`. Enter the database details, the Super Admin email(s) and the Microsoft 365 details. It writes `config/config.php`, creates the tables and takes you to `/setup`.
7. **Activate your Super Admin account** at `/setup`: enter your listed email, open the link that arrives, choose a password.
8. **Delete `public/install.php`** from the server.
9. **Turn on SSL** (AutoSSL). Phone cameras need HTTPS to scan in the in-app scanner.
10. In **Settings**, press **Send a test email to me**. Then invite people under **People**, and review overdue days, locations and practice areas.

Upgrading: upload the new code over the old. Database changes apply automatically on the next page load.

## Email (Microsoft 365)

The tracker sends invitations and reset links from a firm mailbox, e.g. `files@rlcadvocates.co.ke`, through **Microsoft Graph**: Microsoft 365's own sending interface, authorised with an app registration in your tenant. No third-party service is involved and no mailbox password is stored.

Why not the mailbox's username and password (SMTP)? Microsoft is retiring that "Basic authentication" for SMTP submission in Exchange Online. In January 2026 it extended the timeline and said the final removal date will be announced in the second half of 2027. Graph is the supported replacement, so the tracker uses it from day one.

A Microsoft 365 administrator does this once:

1. **Create the sending mailbox.** In the Exchange admin centre, add a **shared mailbox** `files@rlcadvocates.co.ke` (shared mailboxes need no licence).
2. **Register the app.** In the Microsoft Entra admin centre: *App registrations, New registration*, name it `RLC File Tracker`, single tenant. Note the **Directory (tenant) ID** and **Application (client) ID**.
3. **Create a client secret.** *Certificates & secrets, New client secret.* Copy the **value** immediately. Note its expiry date and put a renewal reminder in the calendar: when it expires, emails stop until a new secret is pasted into `config.php`.
4. **Grant Mail.Send to that one mailbox only**, using *RBAC for Applications* in Exchange Online PowerShell. **Do not** grant Mail.Send under the app's API permissions in Entra: that would let it send as anyone in the firm. In outline:
   ```powershell
   Connect-ExchangeOnline
   New-ServicePrincipal -AppId <client-id> -ObjectId <enterprise-app-object-id> -DisplayName "RLC File Tracker"
   New-ManagementScope -Name "FileTrackerMailbox" -RecipientRestrictionFilter "PrimarySmtpAddress -eq 'files@rlcadvocates.co.ke'"
   New-ManagementRoleAssignment -App <client-id> -Role "Application Mail.Send" -CustomResourceScope "FileTrackerMailbox"
   Test-ServicePrincipalAuthorization -Identity <client-id> -Resource files@rlcadvocates.co.ke
   ```
   Check the exact syntax against Microsoft's current page, [Role Based Access Control for Applications in Exchange Online](https://learn.microsoft.com/exchange/permissions-exo/application-rbac), and run the test command before going live.
5. **Put the values in `config/config.php`** (the installer does this):
   ```php
   'mail' => ['driver' => 'graph', 'from' => 'files@rlcadvocates.co.ke',
              'graph' => ['tenant_id' => '…', 'client_id' => '…', 'client_secret' => '…']],
   ```
6. **Test:** *Settings, Send a test email to me.* A failure shows Microsoft's reason on screen and in the audit log.

For local development, set `'driver' => 'log'`. Emails are then saved as HTML files in `storage/mail/` instead of being sent: open one in a browser and click its link.

## Wakili CMS

What we found by inspecting WakiliCMS 9.1.1 read-only on 30 November 2026:

- There is no API or webhook available to this account. Files are listed at **File Management, Manage Files** (`/files/manage_files.php`): 1,840 files, 50 per page, 37 pages.
- Columns: File No, Client, File Name, Date Opened, Responsible Advocate, Assisting Associate, Most Recent Progress, Date Closed, Status. Each row also carries Wakili's internal `file_id`, which we store so that renamed files still match.
- Statuses: Opened, In Progress, Closed, Pending Approval, Rejected, Pending Closure, In Abeyance, Closed & Archived, Dormant, Dormant & Archived. These map to Open, Dormant, Closed or Archived here, and the raw Wakili status is kept on each file.
- Wakili's "Export to Excel" button exports only the page on screen (50 rows), so it cannot pull every file in one go.

### Option 1: Live sync (recommended)

A cron job signs in to Wakili as a dedicated user and reads the Manage Files pages. It issues GET requests only and never submits Wakili's action forms (close, reopen, change advocate and so on). New files opened in Wakili appear here on the next run. Existing files have their details refreshed, and custody is never overwritten.

1. In Wakili, create a user for the sync with the narrowest role that can view Manage Files. **Leave 2-factor authentication off for that one account** (the sync cannot answer a 2FA prompt). Use a long, unique password.
2. Put the credentials in `config/config.php` under `'wakili'`.
3. In **Settings**, tick *Enable scheduled Wakili sync*.
4. In cPanel, go to *Cron Jobs* and add:
   ```
   */30 7-19 * * 1-6 /usr/local/bin/php /home/CPANELUSER/file-tracker/bin/wakili-sync.php >> /home/CPANELUSER/file-tracker/storage/logs/sync.log 2>&1
   ```
   This runs every 30 minutes during office hours. Each run takes about a minute and pauses between pages to keep the load on Wakili light.
5. Run it once by hand from **Wakili import & sync, Sync now**, and check the History table.

Before relying on it: confirm with Wakili (the vendor) that automated read access is acceptable under your agreement, and ask whether they offer an API or scheduled export for version 9.1. If they do, replace `wakili_sync()` in `app/wakili.php` with an API call. Nothing else changes.

### Option 2: File import

Upload a CSV or `.xlsx` at **Wakili import & sync**. Column headings are matched automatically (Wakili's own headings are recognised), and you confirm the mapping before importing. Rows are matched to existing files by Wakili ID, then by file number.

## Day-one rollout

1. Import or sync all files from Wakili.
2. Print labels: **Print labels**, tick *Not yet printed*, select all, print on A4 label sheets. Stick each label on the file spine or cover.
3. Do a registry sweep: in **Scan**, choose *Check in* and scan every file on the shelves. Anything not scanned is on someone's desk.
4. Ask each advocate to scan the files on their desk once. From then on, everything is tracked.

## Project layout

```
file-tracker/
  app/            controllers, views, auth, custody engine, Wakili integration
  bin/            wakili-sync.php (cron)
  config/         config.example.php (config.php is written by the installer, git-ignored)
  database/       schema.sql (tables, roles, permissions, defaults)
  public/         web root: index.php, install.php, assets
  storage/        uploads and logs (web access denied)
```

All output is a draft for review. Verify configuration, permissions and the Wakili arrangement before go-live.
