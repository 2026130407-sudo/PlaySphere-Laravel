# Migration Mapping

How the data of the old player website is copied. Command: `php artisan players:import <backup file>`.

| Old table | New table | Changes |
|---|---|---|
| `users` | `users` | `password_hash` is now `password` (the same encrypted value). `status = active` is now `is_active = 1`, every other status is `0` |
| `user_profiles` | `user_profiles` | None |
| `user_progress` | `user_progress` | None |
| `avatar_selections` | `avatar_selections` | None |
| `game_plays` | `game_plays` | None |
| `game_completions` | `game_completions` | None |
| `reward_transactions` | `reward_transactions` | New column `game`, taken from the reference |
| `user_achievements` | `user_achievements` | None |
| `mood_entries` | `mood_entries` | None |
| `activity_days` | `activity_days` | None |
| `activity_log` | `activity_log` | None |
| `user_game_saves` | `user_game_saves` | None |
| `guest_imports` | `guest_imports` | None |
| `community_posts`, `community_comments`, `community_likes` | the same names | None |

**Not copied:** `user_sessions` (old logins), `rate_limits` (counters) and `schema_migrations` (list of old changes).

| Other data | Goes to |
|---|---|
| Nine articles in `js/articles.js` | `articles`, `article_categories`, `article_sources`, by the seeder |
| Games, challenges, achievements, heroes and badges in `server/rules.php` and `js` | `games`, `challenges`, `achievements`, `avatars`, `vault_items`, by the seeder |
| Tables of the admin project | Same tables. Its accounts were not copied, because the ZIP file contains no database. Create a new Super Admin |

## Safety

- The backup file is read as text and never run as commands.
- Everything is saved together or not at all.
- After copying, the program compares the number of rows with the file, and the XP and points of every account with the sum of its rewards.
- The import refuses a database that already has players.
- `--dry-run` does all checks and saves nothing.
