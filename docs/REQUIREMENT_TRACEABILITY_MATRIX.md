# Requirement Traceability Matrix

Requirement → implementation → source file → test → result → what is left. **29 December 2026.**

**Tested and passed** means: implemented, and the named test was carried out with this result. Files without a folder are in `app/Services/Player` (player side), `app/Services` or `app/Http/Controllers/Admin` (admin side). E and T numbers: [TESTING_EVIDENCE_INDEX.md](TESTING_EVIDENCE_INDEX.md).

## Architecture and safety

| No. | Requirement | Implementation | Source | Test | Result | Left |
|---|---|---|---|---|---|---|
| A1 | One Laravel application for both sides | Two route files, one database | `routes/player.php`, `routes/admin.php` | `PageTest`, `RoleTest`; route list read | Tested and passed | |
| A2 | No use of the old projects while running | Own copies of all files | `public`, `resources` | Search for old paths; clean installation (T02) | Tested and passed | |
| A3 | Originals unchanged | Read only | | Git status, SHA-256 | Tested and passed | |
| A4 | Own database, others protected | Fixed names, limited MySQL user | `AppServiceProvider`, `setup/setup-database.ps1` | `DatabaseTest`, T01, T02 | Tested and passed | Owner's MySQL: set up and checked |
| A5 | Tables, keys, indexes, constraints | 20 migrations, 36 tables, 45 foreign keys | `database/migrations` | `DatabaseTest`, T01 | Tested and passed | |
| A6 | Seeders add no doubles, no fixed passwords | Only missing rows | `database/seeders` | `DatabaseTest`, `CatalogueTest` | Tested and passed | |
| A7 | Backup and restore | Guide with commands | [BACKUP_AND_RESTORE_GUIDE.md](BACKUP_AND_RESTORE_GUIDE.md) | Restore into a test database | Tested and passed | Replacing the real database was not tried |
| A8 | Import of the old accounts | Reads a backup file | `LegacyAccounts` | `LegacyImportTest`, 283 values | Tested and passed | Old and new website do not share later progress |

## Player side

| No. | Requirement | Implementation | Source | Test | Result | Left |
|---|---|---|---|---|---|---|
| P1 | Register, log in, log out | Guard `player`, bcrypt, limits | `Accounts`, `AccountController` | `AccountTest`, E01 to E03 | Tested and passed | No email confirmation |
| P2 | Change password | Ends other logins | `Accounts` | `AccountTest`, browser | Tested and passed | |
| P3 | Reset password by email | Link for 60 minutes, once | `PasswordResetController` | `PageTest`, E48 | Tested and passed on this computer | Real mailbox: **Blocked** |
| P4 | Profile with real data | All numbers from the database | `PlayerState` | `ProfileTest`, E02, E05 | Tested and passed | |
| P5 | 24 games | One page, games in a frame | `public/arcade`, `games.js` | `CatalogueTest`, E04, E49 | All open, all 23 games with rewards won by scripts: tested and passed | Difficulty for people: **Not tested** |
| P6 | Rewards decided by the server | Ticket, checks, ledger | `GameRewards`, `Progress` | `GameRewardTest`, T03 | Tested and passed | A believable score can be invented |
| P7 | Daily challenges | Checked against the records of the day | `DailyRewards` | `DailyRewardTest`, E09, E10 | Tested and passed | |
| P8 | Achievements, Rewards Vault | Unlocked by the server | `Progress` | `DailyRewardTest`, `GameRewardTest`, E12 | Tested and passed | |
| P9 | Saved games | Checked formats for each game | `GameSaves`, `config/game_saves.php` | `SaveAndImportTest` | Tested and passed | |
| P10 | Guest progress | Preview, once, XP calculated again | `GuestImport` | `SaveAndImportTest`, browser | Tested and passed | |
| P11 | 40 characters, Avatar Studio | Choice stored in the account | `AvatarChoice`, `studio.js` | `ProfileTest`, `CatalogueTest`, E07 | Tested and passed | |
| P12 | Immersive Mode with the feet | Size follows the window | `showcase.js` | Six widths | Tested and passed | |
| P13 | Leaderboard: week, month, all time, opt-out | Only registered players | `Leaderboard` | `LeaderboardTest`, E11 | Tested and passed | |
| P14 | Community: posts, comments, likes, own content only | Owner is part of the search | `Community` | `CommunityTest`, E08 | Tested and passed | No moderation by administrators |
| P15 | Mood check-in and history | One reward a day | `DailyRewards` | `DailyRewardTest`, E06 | Tested and passed | |
| P16 | Play & Learn | Video only after a click, no XP | `learn.js` | `CatalogueTest`, browser | Tested and passed | 6 videos "Coming Soon" |
| P17 | Nine articles with sources | In the database | `Player/ArticleController` | `PageTest`, `DatabaseTest`, E34 | Tested and passed | |
| P18 | Contact Us | Demonstration that says so | `player/about.blade.php` | Browser | **Partially implemented** | Decision of the group |

## Admin side

| No. | Requirement | Implementation | Source | Test | Result | Left |
|---|---|---|---|---|---|---|
| M1 | Own login | Guard `admin` | `LoginController`, `LoginRequest` | `LoginTest`, E20 | Tested and passed | No second factor |
| M2 | Three roles | Fixed permissions, checked on the server | `RoleName`, `ArticlePolicy`, `AdminPolicy` | `RoleTest`, E38, E39 | Tested and passed | |
| M3 | Manage administrators | Create, edit, block, reset password | `AdminController`, `AdminAccounts` | `AdminAccountTest`, E36 | Tested and passed | |
| M4 | Articles: create, list, detail, update, delete | Bin instead of erasing | `ArticleController` | `ArticleTest`, E22 to E26 | Tested and passed | |
| M5 | Pictures of articles | Drawn again, private folder | `ArticleImages` | `ArticleImageTest` | Tested and passed | |
| M6 | Categories | Used ones cannot be deleted | `CategoryController` | `CategoryTest` | Tested and passed | |
| M7 | Draft → Pending → Published; Returned → Pending | One class changes the status, with a lock | `ArticleWorkflow` | `WorkflowTest`, E27 to E33 | Tested and passed | |
| M8 | No way around the approval | Policy and status check | `ArticlePolicy`, `ArticleWorkflow` | `WorkflowTest`, direct calls in the browser | Tested and passed | |
| M9 | History, notifications, activity log | Written together with the change | `ArticleWorkflow`, `ActivityLogger` | `NotificationTest`, `ActivityLogTest`, E29, E37 | Tested and passed | |
| M10 | Search and filter | Text, status, category, author, dates | `ArticleFilters`, `DayRange` | `ArticleSearchTest`, `ReportTest` | Tested and passed | |
| M11 | Dashboard with real numbers | Counted in the database, zero shown correctly | `DashboardController` | `DashboardTest`, E21, E28 | Tested and passed | |
| M12 | Reports and PDF | Four reports, list, article | `ArticleReports`, `PdfFile` | `ReportTest`, `ArticlePdfTest`, E35, E45 to E47 | Tested and passed | |

## Quality

| No. | Requirement | Implementation | Source | Test | Result | Left |
|---|---|---|---|---|---|---|
| Q1 | Dark Mode and Soft Lavender Light Mode | One set of colour variables for each | `public/css` | 486 views | Tested and passed | |
| Q2 | 320 to 1440 pixels | Flexible columns, menu for small screens | `public/css`, `resources/css` | Six widths, E13 to E15, E40 | Tested and passed | Real devices: **Not tested** |
| Q3 | Accessibility | Labels, focus, skip link, keyboard | `layout.js`, `main.js` | Browser | Tested and passed | Screen reader: **Not tested** |
| Q4 | Security | See the report | [SECURITY_REPORT.md](SECURITY_REPORT.md) | Automatic tests, review | Tested and passed | No professional test |
| Q5 | Packages maintained and safe | Checked one by one | [PACKAGE_EVALUATION.md](PACKAGE_EVALUATION.md) | Both audits | Tested and passed | |
| Q6 | Repository ready | Public repository | [GITHUB_GUIDE.md](GITHUB_GUIDE.md) | List of files searched for secrets | Tested and passed | Licence: decision of the group |

No requirement has the result "Tested and failed" at the moment. Faults found on the way are in [TESTING_REPORT.md](TESTING_REPORT.md), part 6.
