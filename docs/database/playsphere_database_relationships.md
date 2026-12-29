# PlaySphere Database Relationships

All 45 foreign keys of `playsphere_laravel`, read from the real database on 29 December 2026. Diagram: [playsphere_database_erd.svg](playsphere_database_erd.svg).

**"If the parent is deleted":** CASCADE = the rows go too; SET NULL = the row stays without the link; RESTRICT = MySQL refuses the deletion.

**Player history is protected.** A player with progress, rewards, plays, results, saved games, achievements, moods, characters or history cannot be deleted in the database. Every account has a row in `user_progress` from the start, so this covers all players.

## A. Authentication and accounts

| Column | Refers to | Type | Optional | If the parent is deleted | If its key changes |
|---|---|---|---|---|---|
| `guest_imports.user_id` | `users.id` | one to one | no | CASCADE | NO ACTION |
| `social_accounts.user_id` | `users.id` | many to one | no | CASCADE | NO ACTION |
| `user_profiles.user_id` | `users.id` | one to one | no | CASCADE | NO ACTION |

## B. Admin management

| Column | Refers to | Type | Optional | If the parent is deleted | If its key changes |
|---|---|---|---|---|---|
| `admin_activity_logs.admin_id` | `admins.id` | many to one | yes | SET NULL | NO ACTION |
| `admin_notifications.admin_id` | `admins.id` | many to one | no | CASCADE | NO ACTION |
| `admin_notifications.article_id` | `articles.id` | many to one | no | CASCADE | NO ACTION |
| `admins.role_id` | `admin_roles.id` | many to one | no | RESTRICT | NO ACTION |

## C. Game management

| Column | Refers to | Type | Optional | If the parent is deleted | If its key changes |
|---|---|---|---|---|---|
| `game_providers.created_by` | `admins.id` | many to one | yes | SET NULL | NO ACTION |
| `game_providers.updated_by` | `admins.id` | many to one | yes | SET NULL | NO ACTION |
| `game_versions.game` | `games.code` | many to one | no | RESTRICT | NO ACTION |
| `game_versions.uploaded_by` | `admins.id` | many to one | yes | SET NULL | NO ACTION |
| `games.active_version_id` | `game_versions.id` | many to one | yes | RESTRICT | NO ACTION |
| `games.category` | `game_categories.name` | many to one | no | RESTRICT | CASCADE |
| `games.created_by` | `admins.id` | many to one | yes | SET NULL | NO ACTION |
| `games.provider_id` | `game_providers.id` | many to one | yes | RESTRICT | NO ACTION |
| `games.published_by` | `admins.id` | many to one | yes | SET NULL | NO ACTION |
| `games.updated_by` | `admins.id` | many to one | yes | SET NULL | NO ACTION |

## D. Player game activity

| Column | Refers to | Type | Optional | If the parent is deleted | If its key changes |
|---|---|---|---|---|---|
| `activity_log.user_id` | `users.id` | many to one | no | RESTRICT | NO ACTION |
| `game_completions.game` | `games.code` | many to one | no | RESTRICT | NO ACTION |
| `game_completions.play_id` | `game_plays.id` | many to one | yes | SET NULL | NO ACTION |
| `game_completions.user_id` | `users.id` | many to one | no | RESTRICT | NO ACTION |
| `game_plays.game` | `games.code` | many to one | no | RESTRICT | NO ACTION |
| `game_plays.user_id` | `users.id` | many to one | no | RESTRICT | NO ACTION |
| `user_game_saves.user_id` | `users.id` | many to one | no | RESTRICT | NO ACTION |

## E. XP and rewards

| Column | Refers to | Type | Optional | If the parent is deleted | If its key changes |
|---|---|---|---|---|---|
| `reward_transactions.game` | `games.code` | many to one | yes | RESTRICT | NO ACTION |
| `reward_transactions.user_id` | `users.id` | many to one | no | RESTRICT | NO ACTION |
| `user_progress.user_id` | `users.id` | one to one | no | RESTRICT | NO ACTION |

## F. Avatar system

| Column | Refers to | Type | Optional | If the parent is deleted | If its key changes |
|---|---|---|---|---|---|
| `avatar_selections.hero` | `avatars.code` | many to one | no | RESTRICT | NO ACTION |
| `avatar_selections.user_id` | `users.id` | many to one | no | RESTRICT | NO ACTION |

## G. Community

| Column | Refers to | Type | Optional | If the parent is deleted | If its key changes |
|---|---|---|---|---|---|
| `community_comments.post_id` | `community_posts.id` | many to one | no | CASCADE | NO ACTION |
| `community_comments.user_id` | `users.id` | many to one | no | CASCADE | NO ACTION |
| `community_likes.post_id` | `community_posts.id` | many to one | no | CASCADE | NO ACTION |
| `community_likes.user_id` | `users.id` | many to one | no | CASCADE | NO ACTION |
| `community_posts.user_id` | `users.id` | many to one | no | CASCADE | NO ACTION |

## H. Daily challenges and mood

| Column | Refers to | Type | Optional | If the parent is deleted | If its key changes |
|---|---|---|---|---|---|
| `activity_days.user_id` | `users.id` | many to one | no | RESTRICT | NO ACTION |
| `mood_entries.user_id` | `users.id` | many to one | no | RESTRICT | NO ACTION |

## I. Achievements

| Column | Refers to | Type | Optional | If the parent is deleted | If its key changes |
|---|---|---|---|---|---|
| `user_achievements.achievement` | `achievements.code` | many to one | no | RESTRICT | NO ACTION |
| `user_achievements.user_id` | `users.id` | many to one | no | RESTRICT | NO ACTION |

## J. Wellness articles

| Column | Refers to | Type | Optional | If the parent is deleted | If its key changes |
|---|---|---|---|---|---|
| `article_sources.article_id` | `articles.id` | many to one | no | CASCADE | NO ACTION |
| `article_submission_histories.admin_id` | `admins.id` | many to one | yes | SET NULL | NO ACTION |
| `article_submission_histories.article_id` | `articles.id` | many to one | no | RESTRICT | NO ACTION |
| `articles.admin_id` | `admins.id` | many to one | yes | SET NULL | NO ACTION |
| `articles.category_id` | `article_categories.id` | many to one | no | RESTRICT | NO ACTION |
| `articles.reviewed_by` | `admins.id` | many to one | yes | SET NULL | NO ACTION |
| `articles.submitted_by` | `admins.id` | many to one | yes | SET NULL | NO ACTION |

## Result of the audit

| Check | Result |
|---|---|
| Tables without a primary key | 0 |
| Foreign keys with different data types on both sides | 0 |
| Foreign keys without an index | 0 |
| Rows that refer to a missing parent | 0 |
| Same foreign key declared twice | 0 |
| Indexes made unnecessary by a longer index | 0 |
| Delete rules | 22 RESTRICT, 12 SET NULL, 11 CASCADE |

## Links without a foreign key, and why

These are links in the data that MySQL does not check. None was added: each has a reason.

| Link | Why there is no foreign key |
|---|---|
| `user_game_saves.game` to `games.code` | The column also holds `_shared`, the storage that several games use together. It is not a game, so a foreign key would fail on real saved data. |
| `sessions.user_id` | Laravel's own table. The number can belong to a player or an administrator, so it has no single parent. |
| `password_reset_tokens.email` | Laravel's own table. A row is only a short-lived link. |
| `admin_activity_logs.subject_type`, `subject_id`, `subject_code` | One log for many kinds of records. The log must also survive when its subject is removed. |
| `reward_transactions.ref` | Names what was rewarded, for example a game, a daily challenge or a mood check-in. It points to different tables, so it is text with a unique rule per player. Games also have the real foreign key `game`. |
| `avatar_selections.aura`, `realm` and `avatars.default_realm` | Fixed looks of the website; there is no table for them. |

## Special cases

- **`games` and `game_versions` refer to each other:** a version belongs to a game, and a game names its active version. This is correct, because the active version may be empty.
- **`games.category` refers to the name of a category**, not to its number. A new name reaches all games through the update rule.
- **`user_progress` stores totals** that could be added up from `reward_transactions`. This is deliberate for speed. In the check, the XP total of every player was equal to the sum of the ledger.

