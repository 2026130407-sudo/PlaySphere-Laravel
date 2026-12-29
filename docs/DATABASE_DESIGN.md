# Database Design

**Database:** `playsphere_laravel` in MySQL 8, `utf8mb4`, 36 tables with 45 foreign keys. Diagram: [DATABASE_ERD.md](DATABASE_ERD.md). Every column: [DATA_DICTIONARY.md](DATA_DICTIONARY.md).

## Groups

| Group | Tables |
|---|---|
| Player accounts | `users`, `social_accounts`, `user_profiles`, `user_progress`, `password_reset_tokens` |
| Catalogue | `games`, `game_categories`, `game_versions`, `game_providers`, `challenges`, `achievements`, `avatars`, `vault_items` |
| Player activity | `game_plays`, `game_completions`, `reward_transactions`, `user_achievements`, `mood_entries`, `activity_days`, `activity_log`, `avatar_selections`, `user_game_saves`, `guest_imports` |
| Community | `community_posts`, `community_comments`, `community_likes` |
| Administration | `admin_roles`, `admins`, `admin_activity_logs`, `admin_notifications` |
| Articles | `article_categories`, `articles`, `article_sources`, `article_submission_histories` |
| Laravel | `sessions`, `migrations` |

## Rules kept by the database itself

- **One reward for one thing:** `reward_transactions` allows each reference (for example `game:sudoku:2026-12-29`) only once per player.
- **One person at a provider, one account:** `social_accounts` allows each account number of Google, Facebook or Apple only once, and each provider once per player.
- **One like** per player and post, one import per account, one profile and one progress row per account.
- **Unique** usernames, emails, article addresses and category names.
- **Foreign keys:** a category or role that is in use cannot be deleted. If a player's row is deleted, their private records go too. No page offers this; it is only possible in the database itself.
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

- The program only accepts the database names `playsphere_laravel` and `playsphere_laravel_test` (for parallel tests also `_test_1` to `_test_9`).
- Laravel commands that empty a database are switched off.
- The MySQL user `playsphere_app` can only reach these two databases and cannot delete a table of the real one. For the same reason `php artisan migrate:rollback` does not work there; changes are made with a new migration.
