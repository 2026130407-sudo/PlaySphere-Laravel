# Database Setup and Migration Guide

## What the setup script does

`setup\setup-database.ps1` first checks everything, then shows a summary and asks. Only after `yes` does it change something:

| Step | What is created | Can it be undone? |
|---|---|---|
| 1 | The database `playsphere_laravel` | Yes, it is new. Deleting it deletes what is in it |
| 2 | The MySQL user `playsphere_app` with a random password. If this user exists already, it gets a new password | Yes |
| 3 | The file `.env` with that password. The password is never shown | Yes, delete the file |
| 4 | 36 tables, then games, characters, roles, badges and nine articles | Yes, with the database |
| 5 | Copies of the old player accounts from the newest file in `..\PlaySphere-Backups`. The file is only read | Yes, with the database |

**It never** changes, empties or deletes an existing database, overwrites `.env`, or creates an administrator.

## When it stops before changing anything

`.env` exists already · PHP, an extension, the packages or the styles are missing · MySQL does not answer, refuses the password, or is older than 8 or MariaDB · `playsphere_laravel` already has tables · the backup file is missing · you did not type `yes`.

So a second run on a finished installation is refused.

## Options

| Option | Meaning |
|---|---|
| `-CheckOnly` | Look at everything, change nothing |
| `-PlayerBackup "path\file.sql"` | Use another backup of the old accounts |
| `-WithoutPlayers` | Start without old accounts |
| `-Port 3307`, `-MysqlHost`, `-RootUser` | Another port, server or MySQL administrator |
| `-MysqlExe "path\mysql.exe"` | Another place of `mysql.exe` |
| `-Yes` | Do not ask. Only for automatic tests |

## Rights of the MySQL user

| Database | `playsphere_app` may |
|---|---|
| `playsphere_laravel` | Read, add, change and delete rows; create and change tables. **Not** delete tables |
| All others | Nothing |

## By hand, without the script

1. As MySQL administrator, create the database `playsphere_laravel` (`CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci`) and a user with the rights above.
2. Copy `.env.example` to `.env`. Enter `DB_USERNAME` and `DB_PASSWORD`.
3. Run these one after the other:

```powershell
php artisan key:generate
```

```powershell
php artisan migrate
```

```powershell
php artisan db:seed
```

```powershell
php artisan players:import "D:\laragon\www\PlaySphere-Backups\player-database-20261228-082824.sql"
```

Add `--dry-run` to the last command to check the file without saving.

## Migrations

A migration is a file that creates or changes tables. Laravel remembers in the table `migrations` which ones have run.

| Migrations | Create |
|---|---|
| `2026_12_28_000001` | `sessions` |
| `2026_12_28_000002` to `000003` | `admin_roles`, `admins` |
| `2026_12_28_000004` to `000006` | `article_categories`, `articles`, `article_sources` |
| `2026_12_28_000007` | `admin_activity_logs` |
| `2026_12_28_000008` to `000009` | Review columns of `articles`, `article_submission_histories` |
| `2026_12_28_000010` | `admin_notifications` |
| `2026_12_29_000001` | Player accounts, profiles, progress, password reset |
| `2026_12_29_000002` | Games, challenges, achievements, characters, badges |
| `2026_12_29_000003` | Plays, results, rewards, moods, saved games and other activity |
| `2026_12_29_000004` | Community |
| `2026_12_29_000005` | Picture of an article |
| `2026_12_29_000006` | `social_accounts` |
| `2026_12_29_000007` | Game Management |
| `2026_12_29_000008`, `000010` | Labels of the tables, by group |
| `2026_12_29_000009` | Protection of the player history |

**To change the database later:** make a backup, then a new migration (`php artisan make:migration`), then `php artisan migrate`. Do not edit a migration that has already run. `migrate:rollback` does not work in the real database, because the MySQL user may not delete tables; `migrate:fresh` and similar commands are switched off.

## Seeders

`php artisan db:seed` can run again: it adds what is missing and leaves changed articles as they are. How the old accounts are copied is in [MIGRATION_MAPPING.md](MIGRATION_MAPPING.md).
