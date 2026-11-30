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
| Admin | Everything except the roles and permissions screen. Can add people (as User), edit them, and reset passwords. Cannot change roles. |
| Registrar | Open and edit files, issue and receive files, override custody, desk mode, labels, reports, Wakili import. |
| Secretary | Scan, hand over, return, request, print labels, see movement history. |
| User | Search, scan, hand over files they hold, return, request. |

The Super Admin can adjust any role at **Roles & permissions** (23 permissions across 9 groups). The Super Admin role is locked to full access. The last Super Admin cannot demote themselves.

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
5. **Run the installer:** open `https://files.rlcadvocates.co.ke/install.php`. Enter the database details and create the Super Admin. It writes `config/config.php` and creates the tables.
6. **Delete `public/install.php`** from the server.
7. **Turn on SSL** (AutoSSL). Phone cameras need HTTPS to scan in the in-app scanner.
8. Sign in, add people under **People**, set desk locations and extensions, and review **Settings** (overdue days, locations, practice areas).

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
