# PlaySphere Database Organization

## 1. One database

PlaySphere uses one database, `playsphere_laravel`, for the player side and the admin side.

- MySQL keeps it in its own data folder outside the Laravel project. That folder must never be moved or edited by hand.
- The project holds only the connection in `.env`, the migrations and these documents.
- Backups are next to the project in `PlaySphere-Backups` and never go to GitHub.
- The automatic tests need no database on this server. They start a temporary MySQL server and delete it afterwards (`tests/TemporaryMysql.php`).

## 2. Modules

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

Each module with its diagram and relationships: [playsphere_database_modules.md](playsphere_database_modules.md).

## 3. How to see groups in phpMyAdmin

phpMyAdmin has no folders for tables. Every table has a comment that starts with its group. Settings, Main panel, Database structure, switch on "Show table comments"; then open the database and click the heading "Comment". In HeidiSQL, click the heading "Comment".

These labels are a little finer than the modules of the ERD, and **their letters are different**. The database was not changed for the new ERD.

| Module in the ERD | Labels in phpMyAdmin |
|---|---|
| A. User & Authentication | `A ACCOUNTS` |
| B. Game Management | `C GAMES` |
| C. Player Activity & Game Progress | `D GAME ACTIVITY` |
| D. XP, Points & Rewards | `E REWARDS` |
| E. Avatar & Achievements | `F AVATARS`, `I ACHIEVEMENTS` |
| F. Community & Leaderboard | `G COMMUNITY` |
| G. Wellness & Daily Challenges | `H CHALLENGES` |
| H. Wellness Articles & Approval Workflow | `J ARTICLES` |
| I. Administration & Permissions | `B ADMIN` |
| J. Laravel System & Supporting Tables | `A ACCOUNTS`, `K SYSTEM` |

- **dbdiagram.io:** paste [playsphere_database_schema.dbml](playsphere_database_schema.dbml); it uses the modules of the ERD.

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
| `erd/playsphere_erd_master_overview` | All 36 tables in ten modules, with the links between the modules (A3) |
| `erd/playsphere_erd_module_a_…` to `_j_…` | One diagram for each module (A4) |
| `erd/playsphere_erd_relationship_list` | All 45 foreign keys on one page (A4) |
| `playsphere_database_modules.md` | Every module explained, with its diagram |
| `playsphere_database_schema.dbml` | Schema for dbdiagram.io |
| `playsphere_database_inventory.md` | Every table with purpose, keys and rows |
| `playsphere_database_relationships.md` | Every foreign key and the audit |
| `playsphere_database_validation.md` | Every table before and after the migrations of 29 December 2026 |

The diagrams are there as PNG and SVG. The PDF files are not on GitHub.
