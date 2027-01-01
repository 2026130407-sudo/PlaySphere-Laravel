# Database Design

**Database:** `playsphere_laravel` in MySQL 8, `utf8mb4`, 36 tables with 45 foreign keys. Diagram: [master ERD overview](database/erd/playsphere_erd_master_overview.png). Every column: [DATA_DICTIONARY.md](DATA_DICTIONARY.md).

## Modules

| Module | Tables | Names |
|---|--:|---|
| **A. User & Authentication** | 5 | `users`, `user_profiles`, `social_accounts`, `guest_imports`, `password_reset_tokens` |
| **B. Game Management** | 4 | `games`, `game_categories`, `game_versions`, `game_providers` |
| **C. Player Activity & Game Progress** | 4 | `game_plays`, `game_completions`, `user_game_saves`, `activity_log` |
| **D. XP, Points & Rewards** | 3 | `user_progress`, `reward_transactions`, `vault_items` |
| **E. Avatar & Achievements** | 4 | `avatars`, `avatar_selections`, `achievements`, `user_achievements` |
| **F. Community & Leaderboard** | 3 | `community_posts`, `community_comments`, `community_likes` |
| **G. Wellness & Daily Challenges** | 3 | `challenges`, `activity_days`, `mood_entries` |
| **H. Wellness Articles & Approval Workflow** | 4 | `articles`, `article_categories`, `article_sources`, `article_submission_histories` |
| **I. Administration & Permissions** | 4 | `admins`, `admin_roles`, `admin_activity_logs`, `admin_notifications` |
| **J. Laravel System & Supporting Tables** | 2 | `sessions`, `migrations` |

Diagram and explanation of each module: [database/playsphere_database_modules.md](database/playsphere_database_modules.md). In phpMyAdmin every table has a comment that starts with its group; those labels are a little finer, see [database/playsphere_database_organization.md](database/playsphere_database_organization.md).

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
