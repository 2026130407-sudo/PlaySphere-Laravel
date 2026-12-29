# PlaySphere Database Validation

Before: the backup made directly before the two migrations of 29 December 2026 that protect the player history and label the groups. After: the real database.

| | Before | After |
|---|--:|--:|
| Tables | 36 | 36 |
| Columns | 273 | 273 |
| Foreign keys | 45 | 45 |
| Indexes | 109 | 109 |
| Rows without their parent | 0 | 0 |
| Players whose balance differs from the ledger | 0 | 0 |

## Rows of every table

| Table | Before | After | Contents |
|---|--:|--:|---|
| `achievements` | 6 | 6 | identical |
| `activity_days` | 3 | 3 | identical |
| `activity_log` | 5 | 5 | identical |
| `admin_activity_logs` | 32 | 32 | identical |
| `admin_notifications` | 3 | 3 | identical |
| `admin_roles` | 3 | 3 | identical |
| `admins` | 1 | 1 | identical |
| `article_categories` | 8 | 8 | identical |
| `article_sources` | 26 | 26 | identical |
| `article_submission_histories` | 4 | 4 | identical |
| `articles` | 11 | 11 | identical |
| `avatar_selections` | 9 | 9 | identical |
| `avatars` | 40 | 40 | identical |
| `challenges` | 5 | 5 | identical |
| `community_comments` | 0 | 0 | identical |
| `community_likes` | 0 | 0 | identical |
| `community_posts` | 0 | 0 | identical |
| `game_categories` | 11 | 11 | identical |
| `game_completions` | 1 | 1 | identical |
| `game_plays` | 22 | 22 | identical |
| `game_providers` | 0 | 0 | identical |
| `game_versions` | 0 | 0 | identical |
| `games` | 24 | 24 | identical |
| `guest_imports` | 1 | 1 | identical |
| `migrations` | 18 | 20 | two new rows for the two migrations |
| `mood_entries` | 2 | 2 | identical |
| `password_reset_tokens` | 0 | 0 | identical |
| `reward_transactions` | 6 | 6 | identical |
| `sessions` | 112 | 112 | identical |
| `social_accounts` | 0 | 0 | identical |
| `user_achievements` | 0 | 0 | identical |
| `user_game_saves` | 13 | 13 | identical |
| `user_profiles` | 2 | 2 | identical |
| `user_progress` | 2 | 2 | identical |
| `users` | 2 | 2 | identical |
| `vault_items` | 8 | 8 | identical |
