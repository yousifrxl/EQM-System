# MEMS: Medical Equipment Maintenance and Fault Management System

A web system for hospitals to register medical equipment, report faults, assign repairs, track spare parts, schedule preventive maintenance and report on the results.

Built with Laravel 12, PHP 8.2, MySQL (the MariaDB server in XAMPP) and Bootstrap 5.3.

> The system records maintenance information only. It does not replace technical inspection, calibration, repair or safety approval by qualified personnel.

## Set up

You need XAMPP (PHP 8.2 or later), [Composer](https://getcomposer.org) and Git. Node.js is needed only to change the CSS or JavaScript.

1. Open **XAMPP Control Panel** and click **Start** next to **MySQL**.
2. Open <http://localhost/phpmyadmin> (start Apache as well for this) and create two databases with the collation `utf8mb4_unicode_ci`: `mems_db` for the system and `mems_test` for the automated tests.
3. In a terminal, in the project folder, run these commands one at a time:

   ```bash
   composer install
   ```

   ```bash
   php -r "file_exists('.env') || copy('.env.example', '.env');"
   ```

   ```bash
   php artisan key:generate
   ```

   ```bash
   php artisan migrate --seed
   ```

   If your MySQL `root` user has a password, write it after `DB_PASSWORD=` in `.env` before the last command.

4. Start the system and open <http://127.0.0.1:8000>:

   ```bash
   php artisan serve
   ```

To go back to fresh demo data at any time, run `php artisan migrate:fresh --seed`. **This deletes everything in `mems_db`.**

### Demo accounts

All demo accounts use the password in `DEMO_PASSWORD` in `.env`.

| Role | Email | Starts on |
|---|---|---|
| System Administrator | `admin@mems.test` | Users |
| Maintenance Officer | `officer@mems.test` | Today |
| Hospital Management | `management@mems.test` | Overview |
| Department Staff, Radiology | `f.ali@mems.test` | Requests |
| Department Staff, ICU | `n.khaled@mems.test` | Requests |
| Department Staff, Cardiology | `s.younis@mems.test` | Requests |
| Department Staff, Surgery | `d.hamad@mems.test` | Requests |
| Technician, radiology | `a.salem@mems.test` | Repairs |
| Technician, life support | `m.omar@mems.test` | Repairs |

## Demonstration (about 10 minutes)

This follows the General Scenario. Use a private window for each person, so they can all stay signed in.

1. **F. Ali** (staff): *Report a fault*. Choose EQ-0013, describe the fault, tick *The device cannot be used*, add a photo and submit.
2. **H. Faraj** (officer): click the bell, open the new request, then *Start review*. Choose the effect on services and watch the suggested priority. Assign A. Salem.
3. **A. Salem** (technician): open the repair and *Start repair*. Add a part and try a quantity above the stock. Try *Repair complete* without a test result. Then fill it in and complete.
4. **F. Ali**: open the request, check the dates of each step and *Confirm and close request*.
5. **H. Faraj**: open EQ-0013 to see its history, then *Preventive* for the overdue work.
6. **R. Nasser** (management): *Overview*, then *Reports* and both exports.
7. **L. Mansour** (admin): *Audit log* shows every step with name and time.

## How it is built

| Folder | Contents |
|---|---|
| `app/Enums` | Roles, statuses and levels. `RequestStatus::next()` lists every allowed status change |
| `app/Models` | One class per table |
| `app/Services` | The business rules. `RequestWorkflow`, `StockService` and `PreventiveService` save each step completely or not at all |
| `app/Policies` | Who may open or change one particular record |
| `app/Http` | Controllers, form validation and the role check |
| `config/mems.php` | Values the hospital can change: priority rule, upload limits, "due soon" days, frequent-fault limit |
| `routes/web.php` | Every page, grouped by role |
| `tests` | Automated tests |

### Rules decided during development

The requirements left these open. Confirm them with the supervisor.

- **Priority suggestion** = importance (1–4) + impact on services (1–4) + 1 if no similar device is available. 2–3 is Low, 4–5 Medium, 6 High, 7 or more Critical. The officer always decides.
- **Similar device** = same equipment name, operational, with no open request.
- **Downtime** starts at the report if the device cannot be used, otherwise when the repair starts. It ends when the repair is finished.
- **Device status** follows its open requests: Under maintenance while one is being repaired, Out of service while one keeps it down, otherwise Operational.
- **Request information** returns the request to Submitted. **Reject** closes it with a reason, and reports do not count it as a fault.
- **Reassigning** creates a new task. The earlier task stays in the history and can no longer be changed.
- **Due soon** = within 14 days, or within half the interval for short intervals.
- **Notifications** are shown in the system only. No email is sent.

### Additions to the database design

- `maintenance_requests.service_impact`, `maintenance_tasks.target_completion_date` and `maintenance_tasks.instructions`, for the fields in Figure 7
- `equipment.photo_path`, for the photo in Figure 4
- `sessions`, which Laravel uses for signed-in users

## Tests

MySQL must be running. The tests use `mems_test` only and refuse to start on any other database.

```bash
php artisan test
```

### Performance check (NFR-05)

These commands fill `mems_test` with 5,000 devices and 50,000 requests. In Git Bash:

```bash
DB_DATABASE=mems_test php artisan migrate:fresh
```

```bash
DB_DATABASE=mems_test php artisan db:seed --class=LoadTestSeeder
```

Measured on the development PC (24 threads, XAMPP default settings) through Apache:

| Page | One user | 50 users at once, slowest |
|---|---|---|
| Equipment list and search | 0.3 s | 1.2 s |
| Request list and search | 0.3 s | 1.6 s |
| Repairs | 0.2 s | 1.1 s |
| Today and Overview | 0.3 s | 1.5 s |
| Report over 6 months | 0.8 s | not a target, see below |
| Report over 3 years | 1.1 s | not a target, see below |

Reports read thousands of rows each time. Five people running one at the same moment wait about 1 second. Fifty would wait much longer.

## Back up and restore (NFR-06)

Back up the database and photos to `backups/<date>_<time>`. The newest 14 backups are kept.

```bash
php artisan mems:backup
```

**Every day automatically:** in Windows Task Scheduler, choose *Create Basic Task*, *Daily*, *Start a program*, and select `scripts\backup.bat`. MySQL must be running at that time. Set `BACKUP_FOLDER` in `.env` to a different disk, because a backup on the same disk is lost with it.

**Restore:**

1. Stop the system, so nobody changes data.
2. In phpMyAdmin, create an empty database, for example `mems_restored`, with the collation `utf8mb4_unicode_ci`.
3. In Git Bash, load the backup into it:

   ```bash
   /c/xampp/mysql/bin/mysql.exe -u root -p --default-character-set=utf8mb4 mems_restored < backups/DATE_TIME/database.sql
   ```

4. Copy the contents of `backups/DATE_TIME/photos` into `storage/app/private`.
5. Set `DB_DATABASE=mems_restored` in `.env`, run `php artisan cache:clear` and start the system. The old database stays untouched until you delete it.

## Use it with Apache

The project also works at <http://localhost/EQM-System/public> when Apache is running. The `.htaccess` file in the project folder blocks everything outside `public`, including `.env`. Do not delete it.

For real use, also do this:

1. In `.env`, set `APP_ENV=production`, `APP_DEBUG=false` and `APP_URL`, and give MySQL its own user and password.
2. Create real accounts, then deactivate the demo accounts.
3. Use HTTPS and set `SESSION_SECURE_COOKIE=true`.
4. After each update, run `php artisan migrate` and `php artisan view:cache`.

Preventive alerts are checked on the first page opened each day. On a server with a scheduler, `php artisan schedule:run` every minute does it at 06:00 instead.

## Change the design

The design is called *Clinical calm*; its rules are in `docs/ui-polish/DESIGN.md`. The hospital name above the menu is `HOSPITAL_NAME` in `.env`. Colours and sizes are at the top of `resources/css/app.css`, the frame is `resources/views/components/layout.blade.php`, and the menu with its counts is `Role::menu()` in `app/Enums/Role.php` and the layout. The 6-month line under each device comes from `app/Services/MaintenancePulse.php` and `resources/views/components/pulse.blade.php`. The font is Schibsted Grotesk (SIL Open Font License) and the icons are from Tabler Icons (MIT).

Edit `resources/css/app.css` or `resources/js`, then run `npm install` once and `npm run build`. The result in `public/build` is part of the repository, so other computers do not need Node.js.

## Requirements

| Requirements | Where | Tests |
|---|---|---|
| FR-01, FR-04 | Login, role check on every route | `LoginTest`, `PermissionTest` |
| FR-02, FR-03, FR-05, FR-06 | Users, Departments, Change my password | `AdministrationTest` |
| FR-07 to FR-12 | Equipment | `EquipmentTest` |
| FR-13 to FR-16 | Report a fault, Requests | `FaultReportTest` |
| FR-17 to FR-25, FR-27 | Requests, Review, Repairs | `WorkflowTest` |
| FR-26, FR-28, FR-29 | Parts, parts on the repair page | `SparePartsTest` |
| FR-30 | Labor and parts cost, Maintenance cost report | `ReportTest` |
| FR-31 to FR-33 | Preventive | `PreventiveTest` |
| FR-34 to FR-38 | Notifications | `WorkflowTest`, `SparePartsTest`, `PreventiveTest` |
| FR-39 to FR-42 | Today, Overview, Reports, exports | `ReportTest` |
| NFR-01 to NFR-04 | Hashed passwords, 30-minute sessions, upload checks, audit log | `LoginTest`, `FaultReportTest`, `AdministrationTest` |
| NFR-05 | Performance check above | Measured by hand |
| NFR-06 | Back up and restore | `BackupTest` |
| NFR-07 | Transactions, foreign keys, CHECK rules | `DatabaseRulesTest`, `WorkflowTest` |

## Known gaps

- **Browsers (NFR-10):** checked in Microsoft Edge at desktop, tablet and phone width. Firefox still needs a check by hand.
- **Usability (NFR-08):** the 3-minute target for a first fault report needs a trial with real staff.
- **MySQL 8 (NFR-12):** developed and tested on MariaDB 10.4 from XAMPP. It uses only features that MySQL 8 also has, but it has not been run there.
- **Arabic interface (NFR-16, optional):** not built. Arabic text can be entered in every field.
- **PDF:** made with the browser's *Save as PDF*, not created on the server.
- **Future work from the proposal:** QR codes, mobile app, hospital system integration, fault prediction.
