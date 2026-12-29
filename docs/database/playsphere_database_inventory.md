# PlaySphere Database Inventory

**Database:** `playsphere_laravel`, MySQL 8.4.3, the only database of PlaySphere. Read from the real database on 29 December 2026.

**Totals:** 36 tables, 273 columns, 45 foreign keys, 109 indexes, 3 check rules. No views, triggers or stored routines. Every table uses InnoDB, `utf8mb4` and has a primary key.

**All 36 tables are required.** None is a duplicate and none is obsolete. An empty table belongs to a finished function that has no records yet. The row counts are of that day; they grow while the website is used.

## A. Authentication and accounts

| Table | Purpose | Used in | Rows | Columns | Primary key | Unique | Refers to | Used by tables | Indexes |
|---|---|---|--:|--:|---|---|---|---|--:|
| `guest_imports` | guest progress taken over | registration of guests | 1 | 4 | `user_id` | `guest_id` | `users` | - | 2 |
| `password_reset_tokens` | links for a new password | password reset | 0 | 3 | `email` | - | - | - | 1 |
| `sessions` | open visits (Laravel) | login of both sides | 123 | 6 | `id` | - | - | - | 3 |
| `social_accounts` | Google, Facebook, Apple logins | Social Login | 0 | 7 | `id` | (`provider`, `provider_user_id`); (`user_id`, `provider`) | `users` | - | 3 |
| `user_profiles` | profile and settings | profile, community, leaderboard | 2 | 9 | `user_id` | - | `users` | - | 1 |
| `users` | player accounts | login, all player pages | 2 | 9 | `id` | `email`; `public_id`; `username` | - | 16 tables | 4 |

## B. Admin management

| Table | Purpose | Used in | Rows | Columns | Primary key | Unique | Refers to | Used by tables | Indexes |
|---|---|---|--:|--:|---|---|---|---|--:|
| `admin_activity_logs` | what administrators did | activity log | 32 | 8 | `id` | - | `admins` | - | 5 |
| `admin_notifications` | messages to administrators | notifications | 3 | 7 | `id` | - | `admins`, `articles` | - | 3 |
| `admin_roles` | roles of administrators | admin permissions | 3 | 5 | `id` | `name` | - | `admins` | 2 |
| `admins` | administrator accounts | admin login, all admin pages | 1 | 10 | `id` | `email` | `admin_roles` | 7 tables | 3 |

## C. Game management

| Table | Purpose | Used in | Rows | Columns | Primary key | Unique | Refers to | Used by tables | Indexes |
|---|---|---|--:|--:|---|---|---|---|--:|
| `game_categories` | categories of games | Game Library, Game Management | 11 | 4 | `id` | `name` | - | `games` | 2 |
| `game_providers` | approved websites | Game Management | 0 | 8 | `id` | `domain` | `admins` | `games` | 4 |
| `game_versions` | uploaded ZIP files | Game Management | 0 | 17 | `id` | `folder`; (`game`, `number`) | `games`, `admins` | `games` | 5 |
| `games` | Game Library | Game Library, Game Management | 24 | 34 | `code` | - | `game_versions`, `game_categories`, `admins`, `game_providers` | `game_completions`, `game_plays`, `game_versions`, `reward_transactions` | 10 |

## D. Player game activity

| Table | Purpose | Used in | Rows | Columns | Primary key | Unique | Refers to | Used by tables | Indexes |
|---|---|---|--:|--:|---|---|---|---|--:|
| `activity_log` | history of a player | profile history | 5 | 5 | `id` | - | `users` | - | 2 |
| `game_completions` | completed games | game history, rewards | 1 | 11 | `id` | (`play_id`, `event_no`) | `games`, `game_plays`, `users` | - | 5 |
| `game_plays` | opened games | game history, rewards | 22 | 7 | `id` | `token` | `games`, `users` | `game_completions` | 4 |
| `user_game_saves` | saved games of players | saved games | 13 | 6 | `id` | (`user_id`, `game`) | `users` | - | 2 |

## E. XP and rewards

| Table | Purpose | Used in | Rows | Columns | Primary key | Unique | Refers to | Used by tables | Indexes |
|---|---|---|--:|--:|---|---|---|---|--:|
| `reward_transactions` | ledger of XP and points | rewards, leaderboard, reports | 6 | 11 | `id` | (`user_id`, `ref`) | `games`, `users` | - | 5 |
| `user_progress` | XP, points and level | profile, leaderboard | 2 | 6 | `user_id` | - | `users` | - | 1 |
| `vault_items` | badges in the Rewards Vault | Rewards Vault | 8 | 3 | `id` | - | - | - | 1 |

## F. Avatar system

| Table | Purpose | Used in | Rows | Columns | Primary key | Unique | Refers to | Used by tables | Indexes |
|---|---|---|--:|--:|---|---|---|---|--:|
| `avatar_selections` | chosen characters | Avatar Studio | 9 | 7 | `id` | (`user_id`, `hero`); (`user_id`, `is_active`) | `avatars`, `users` | - | 4 |
| `avatars` | list of characters | Avatar Studio | 40 | 6 | `code` | - | - | `avatar_selections` | 2 |

## G. Community

| Table | Purpose | Used in | Rows | Columns | Primary key | Unique | Refers to | Used by tables | Indexes |
|---|---|---|--:|--:|---|---|---|---|--:|
| `community_comments` | comments on posts | Community | 0 | 5 | `id` | - | `community_posts`, `users` | - | 3 |
| `community_likes` | likes on posts | Community | 0 | 4 | `id` | (`post_id`, `user_id`) | `community_posts`, `users` | - | 3 |
| `community_posts` | posts of players | Community | 0 | 5 | `id` | - | `users` | `community_comments`, `community_likes` | 2 |

## H. Daily challenges and mood

| Table | Purpose | Used in | Rows | Columns | Primary key | Unique | Refers to | Used by tables | Indexes |
|---|---|---|--:|--:|---|---|---|---|--:|
| `activity_days` | actions that count once a day | Daily Challenges | 3 | 4 | `id` | (`user_id`, `kind`, `day`) | `users` | - | 2 |
| `challenges` | list of daily challenges | Daily Challenges | 5 | 7 | `code` | - | - | - | 1 |
| `mood_entries` | mood check-ins | mood check-in, Daily Challenges | 2 | 6 | `id` | - | `users` | - | 2 |

## I. Achievements

| Table | Purpose | Used in | Rows | Columns | Primary key | Unique | Refers to | Used by tables | Indexes |
|---|---|---|--:|--:|---|---|---|---|--:|
| `achievements` | list of achievements | Achievements | 6 | 5 | `code` | - | - | `user_achievements` | 1 |
| `user_achievements` | unlocked achievements | Achievements | 0 | 5 | `id` | (`user_id`, `achievement`) | `achievements`, `users` | - | 3 |

## J. Wellness articles

| Table | Purpose | Used in | Rows | Columns | Primary key | Unique | Refers to | Used by tables | Indexes |
|---|---|---|--:|--:|---|---|---|---|--:|
| `article_categories` | categories of articles | Wellness Articles, categories | 8 | 5 | `id` | `name`; `slug` | - | `articles` | 3 |
| `article_sources` | sources of articles | Wellness Articles | 26 | 7 | `id` | (`article_id`, `position`) | `articles` | - | 2 |
| `article_submission_histories` | steps of the approval | approval workflow, reports | 4 | 6 | `id` | - | `admins`, `articles` | - | 4 |
| `articles` | wellness articles | Wellness Articles, article management | 11 | 18 | `id` | `slug` | `admins`, `article_categories` | `admin_notifications`, `article_sources`, `article_submission_histories` | 8 |

## K. System

| Table | Purpose | Used in | Rows | Columns | Primary key | Unique | Refers to | Used by tables | Indexes |
|---|---|---|--:|--:|---|---|---|---|--:|
| `migrations` | database steps (Laravel) | Laravel | 20 | 3 | `id` | - | - | - | 1 |

## Functions without a table of their own

This is on purpose; more tables would store the same facts twice.

- **Completed challenges and reward history** are lines in `reward_transactions`.
- **Permissions** are rules of each role in the program (`app/Policies`).
- **Level** is calculated by MySQL from the XP in `user_progress`.
- **Saved progress inside a game** is in `user_game_saves`.

Every column with its type: [playsphere_database_schema.dbml](playsphere_database_schema.dbml).
