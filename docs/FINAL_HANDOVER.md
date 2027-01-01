# Final Handover

**1 January 2027**

## A. Project status

| | |
|---|---|
| **Existed already** | One Laravel application with player side and admin side, 24 games, 40 characters, articles with approval, import of the old accounts, 29 documents |
| **Checked** | Code, all 96 addresses, 24 games, roles, database, setup, backup, 486 page views at six widths, 526 direct requests, every document |
| **Corrected** | Safety faults, other faults found by testing, and out-of-date statements in the documents: [TESTING_REPORT.md](TESTING_REPORT.md), [SECURITY_REPORT.md](SECURITY_REPORT.md) |
| **Added** | Check mode of the setup, tests, evidence, report draft, and 17 documents, for example troubleshooting, email, moderator manual, traceability |
| **Not complete** | Emails to a real mailbox, contact form, parts of the report only the group can write: [GAP_ANALYSIS.md](GAP_ANALYSIS.md), part 3 |

## B. Structure

| | |
|---|---|
| Project folder | `D:\laragon\www\PlaySphere-Laravel` |
| Player side | http://127.0.0.1:8001 |
| Admin side | http://127.0.0.1:8001/admin |
| Versions | Laravel 13.49.0, PHP 8.3.33, MySQL 8.4.3 |
| Database | `playsphere_laravel`; tests use a temporary MySQL server |
| Needs | PHP 8.3 or newer, MySQL 8, Composer 2; Node.js 22 only to build styles |
| Start | Double-click `start-playsphere.bat` |

## C. Installation

**On the owner's computer this is done** (29 December 2026), with the old accounts and a first Super Admin. Do not run the setup there again; it would refuse. To use PlaySphere, start MySQL in Laragon and double-click `start-playsphere.bat`.

**On another computer:** start MySQL in Laragon. Then, in the project folder:

1. **Look first. Changes nothing:**

```powershell
powershell -ExecutionPolicy Bypass -File setup\setup-database.ps1 -CheckOnly
```

2. **Set up. Creates two new databases, a limited MySQL user and `.env`,** and copies the two old accounts. It asks before it starts:

```powershell
powershell -ExecutionPolicy Bypass -File setup\setup-database.ps1
```

3. **Create your administrator. Adds one account:**

```powershell
php artisan admin:create-super
```

4. Double-click `start-playsphere.bat`.

Every step and all commands: [INSTALLATION_GUIDE.md](INSTALLATION_GUIDE.md), [DATABASE_SETUP_GUIDE.md](DATABASE_SETUP_GUIDE.md).

## D. Accounts

| Who | How |
|---|---|
| First Super Admin | `php artisan admin:create-super`. You choose email and password; nothing is included in the project |
| Other administrators | Super Admin > Administrators > **New account** |
| Players | **Register** on the website. The two old accounts keep their passwords |
| Roles | Super Admin: everything. Admin: own articles, categories, preparing games, looking up players. Moderator: reads only. See [ROLE_AND_PERMISSION_MATRIX.md](ROLE_AND_PERMISSION_MATRIX.md) |

## E. Tests

- 460 automatic tests with 4,928 checks: all passed.
- 18 of 24 games played to a win with a stored reward; 5 opened but not won; 1 gives no reward by design.
- Not tested: real phones, screen reader, other browsers, online games for two, public server.
- The setup in the owner's MySQL was checked: 32 tables, 2 old accounts with 278 equal values, limited rights, original database unchanged. See [MIGRATION_REPORT.md](MIGRATION_REPORT.md).

Results: [TESTING_REPORT.md](TESTING_REPORT.md). Pictures: [TESTING_EVIDENCE_INDEX.md](TESTING_EVIDENCE_INDEX.md).

## F. Documents

| For | Start with |
|---|---|
| Installing | [INSTALLATION_GUIDE.md](INSTALLATION_GUIDE.md), [TROUBLESHOOTING.md](TROUBLESHOOTING.md) |
| Submitting | [IMS566_REQUIREMENTS_MAPPING.md](IMS566_REQUIREMENTS_MAPPING.md), [PROJECT_REPORT.md](PROJECT_REPORT.md) and the Word file in `docs/report` |
| Presenting | [DEMONSTRATION_GUIDE.md](DEMONSTRATION_GUIDE.md) |
| Adding games | [GAME_MANAGEMENT_GUIDE.md](GAME_MANAGEMENT_GUIDE.md) |
| Using | Manuals for [players](PLAYER_USER_MANUAL.md), [administrators](ADMIN_USER_MANUAL.md), [moderators](MODERATOR_USER_MANUAL.md) |
| Understanding the program | [APPLICATION_STRUCTURE.md](APPLICATION_STRUCTURE.md), [SYSTEM_ARCHITECTURE.md](SYSTEM_ARCHITECTURE.md), [DATABASE_ERD.md](DATABASE_ERD.md) |

The complete list is in the `README.md`.

## G. GitHub

The project is in the **private** repository https://github.com/2026130407-sudo/PlaySphere-Laravel. Only the owner has access. It contains no `.env`, no backup and no player data. The two old repositories were not changed. See [GITHUB_GUIDE.md](GITHUB_GUIDE.md).

## H. What only you can do

| Action | Why |
|---|---|
| Use only the new website from now on | Progress on the old website is not copied any more |
| Log in once with the second old player account | Only its owner knows the password. The first one and the Super Admin were used successfully |
| Give your lecturer and your group access to the repository; decide about a licence | Only you decide who sees your work |
| Mail account; target of the contact form | They need your account and a decision |
| Team roles, contact, reflection, declaration about AI | Only the group can write them |
| Login with Google, Facebook and Apple: `php artisan migrate`, apps at the providers, values in `.env`, own test | Only you can have accounts there. Steps: [SOCIAL_LOGIN_SETUP_GUIDE.md](SOCIAL_LOGIN_SETUP_GUIDE.md) |
| Practise the demonstration once | |

## Keep private

`.env`, the folder `D:\laragon\www\PlaySphere-Backups`, the backups in `server\storage\backups` of the old project and the original ZIP files. They contain a password or personal data. Do not hand them in or upload them.
