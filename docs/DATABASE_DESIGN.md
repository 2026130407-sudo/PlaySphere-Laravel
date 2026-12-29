# Database Design

**Database:** `playsphere_laravel` in MySQL 8, `utf8mb4`, 36 tables with 45 foreign keys. Diagram: [DATABASE_ERD.md](DATABASE_ERD.md). Every column: [DATA_DICTIONARY.md](DATA_DICTIONARY.md).

## Groups

| Group | Tables | Names |
|---|--:|---|
| **A. Authentication and accounts** | 6 | `guest_imports`, `password_reset_tokens`, `sessions`, `social_accounts`, `user_profiles`, `users` |
| **B. Admin management** | 4 | `admin_activity_logs`, `admin_notifications`, `admin_roles`, `admins` |
| **C. Game management** | 4 | `game_categories`, `game_providers`, `game_versions`, `games` |
| **D. Player game activity** | 4 | `activity_log`, `game_completions`, `game_plays`, `user_game_saves` |
| **E. XP and rewards** | 3 | `reward_transactions`, `user_progress`, `vault_items` |
| **F. Avatar system** | 2 | `avatar_selections`, `avatars` |
| **G. Community** | 3 | `community_comments`, `community_likes`, `community_posts` |
| **H. Daily challenges and mood** | 3 | `activity_days`, `challenges`, `mood_entries` |
| **I. Achievements** | 2 | `achievements`, `user_achievements` |
| **J. Wellness articles** | 4 | `article_categories`, `article_sources`, `article_submission_histories`, `articles` |
| **K. System** | 1 | `migrations` |

Every table has a comment that starts with its group. Diagrams, DBML file, inventory and audit: [database/playsphere_database_organization.md](database/playsphere_database_organization.md).

## Rules kept by the database itself

- **One reward for one thing:** `reward_transactions` allows each reference (for example `game:sudoku:2026-12-29`) only once per player.
- **One person at a provider, one account:** `social_accounts` allows each account number of Google, Facebook or Apple only once, and each provider once per player.
- **One like** per player and post, one import per account, one profile and one progress row per account.
- **Unique** usernames, emails, article addresses and category names.
- **Foreign keys:** a category or role that is in use cannot be deleted. A player with progress or history cannot be deleted either; MySQL refuses it. Every account has progress from the start. No page of the website deletes accounts.
- **No rewards without a check:** `games` refuses rewards for uploaded and external games and for games without a checked result, such as Snaker.io.
- **Checks:** only a badge from the Rewards Vault may take points away; saved games and settings must be valid data.

## Rules kept by the program

- All changes of XP and points go through `Progress`. It locks the player's row, writes the ledger and the totals together, or nothing.
- History and activity log can only be read. The models refuse changes.
- Articles go to the bin first (`deleted_at`). Games are only marked as deleted; their versions and the history of the players stay.
- The files of uploaded games are not in the database but in `storage/app/private/games`; `game_versions` knows their folder and checksum.

## Times

Times are saved in UTC; those of the player side with milliseconds. The day of a reward, mood or challenge is the day in Malaysia, saved in its own column `day`. A new day starts at midnight in Kuala Lumpur.

## Protection

- The program only accepts the database `playsphere_laravel`. The automatic tests start their own temporary MySQL server and delete it afterwards.
- Laravel commands that empty a database are switched off.
- The MySQL user `playsphere_app` can only reach this database and cannot delete a table. For the same reason `php artisan migrate:rollback` does not work there; changes are made with a new migration.
