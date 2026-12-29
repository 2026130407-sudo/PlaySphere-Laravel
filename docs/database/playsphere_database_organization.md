# PlaySphere Database Organization

## 1. One database

PlaySphere uses one database, `playsphere_laravel`, for the player side and the admin side.

- MySQL keeps it in its own data folder outside the Laravel project. That folder must never be moved or edited by hand.
- The project holds only the connection in `.env`, the migrations and these documents.
- Backups are next to the project in `PlaySphere-Backups` and never go to GitHub.
- The automatic tests need no database on this server. They start a temporary MySQL server and delete it afterwards (`tests/TemporaryMysql.php`).

## 2. Groups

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

`mood_entries` is with the challenges, because a mood check-in is one of them. `activity_log` is the history that a player sees in the profile; the actions of administrators are in `admin_activity_logs`.

## 3. How to see the groups

phpMyAdmin has no folders for tables. Instead, every table has a comment that starts with its group, for example `D GAME ACTIVITY: opened games`.

- **phpMyAdmin:** Settings, Main panel, Database structure, switch on "Show table comments". Then open the database and click the heading "Comment" to sort by group.
- **HeidiSQL:** open the database and click the heading "Comment".
- **SQL:** `SELECT table_comment, table_name FROM information_schema.tables WHERE table_schema = 'playsphere_laravel' ORDER BY 1, 2;`
- **dbdiagram.io:** paste [playsphere_database_schema.dbml](playsphere_database_schema.dbml); each group has its own colour.

## 4. Why no table was renamed, merged or removed

- **Names:** they already follow the style of Laravel. `reward_transactions` alone is written in 35 places in 19 files; a new name would only change the look and could break the website.
- **Merging:** `game_plays` (openings), `game_completions` (results), `reward_transactions` (ledger) and `activity_log` (text for the player) look alike but hold different facts.
- **Removing:** every table is used by the website or by Laravel.

## 5. Changes of 29 December 2026

| Migration | Change |
|---|---|
| `2026_12_29_000008_label_tables_by_module` | First labels, in six modules |
| `2026_12_29_000009_protect_player_history` | Ten foreign keys to `users` refuse the deletion of a player instead of deleting the history too |
| `2026_12_29_000010_label_tables_by_function` | Labels in the groups A to K |

None of them changes a name, column, index or existing record. All were tried on a restored backup first, forwards and backwards. A new table gets its label in its own migration: `$table->comment('C GAMES: purpose');`

## 6. Possible improvements for later

| Idea | Benefit | Why not now |
|---|---|---|
| Let MySQL check that the active version belongs to the same game | One more rule in the database | The website already checks it, and there are no wrong rows |
| Call every game column `game_code` instead of `game` | Clearer name | Changes several tables and the website code |
| Use one type for all times (`timestamp` or `datetime(3)`) | More uniform | Converts existing times; a mistake would shift dates |
| Decide how long to keep `sessions`, `game_plays` and `admin_activity_logs` | Smaller tables after years of use | Would delete records, so it is the owner's decision |

## 7. Files in this folder

| File | Content |
|---|---|
| `playsphere_database_erd.svg`, `.png` | Complete diagram |
| `playsphere_database_erd_a_accounts` to `_j_articles` | One diagram for each group, with all columns |
| `playsphere_database_schema.dbml` | Schema for dbdiagram.io |
| `playsphere_database_inventory.md` | Every table with purpose, keys and rows |
| `playsphere_database_relationships.md` | Every foreign key and the audit |
| `playsphere_database_validation.md` | Every table before and after |
