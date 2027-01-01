# PlaySphere Database Modules

The 36 tables of `playsphere_laravel` in ten modules. Each table belongs to exactly one module. The modules exist only in the documents; the database itself was not changed for them.

![Master ERD overview](erd/playsphere_erd_master_overview.png)

**How to read the diagrams:** a coloured label such as "A users.id" is a link to a table of another module. 1:1 means one to one, 1:M one to many. A many-to-many relationship always uses a linking table.

**In numbers:** 45 foreign keys, 18 inside a module and 27 between modules.

## A. User & Authentication

Player accounts and how players log in. `users` is the centre of the database: 16 tables refer to it, 13 of them in other modules.

![A. User & Authentication](erd/playsphere_erd_module_a_user_authentication.png)

| Table | Purpose |
|---|---|
| `users` | player accounts |
| `user_profiles` | profile and settings |
| `social_accounts` | Google, Facebook, Apple logins |
| `guest_imports` | guest progress taken over |
| `password_reset_tokens` | links for a new password |

**Inside the module**

- `guest_imports.user_id` to `users.id` (1:1)
- `social_accounts.user_id` to `users.id` (1:M)
- `user_profiles.user_id` to `users.id` (1:1)

**Used by:** module G: `activity_days`, `mood_entries`; module C: `activity_log`, `game_completions`, `game_plays`, `user_game_saves`; module E: `avatar_selections`, `user_achievements`; module F: `community_comments`, `community_likes`, `community_posts`; module D: `reward_transactions`, `user_progress`.

`password_reset_tokens` has no foreign key; Laravel finds the player by the email address.

## B. Game Management

The Game Library and Game Management: the games, their categories, uploaded versions and approved websites.

![B. Game Management](erd/playsphere_erd_module_b_game_management.png)

| Table | Purpose |
|---|---|
| `games` | Game Library |
| `game_categories` | categories of games |
| `game_versions` | uploaded ZIP files |
| `game_providers` | approved websites |

**Inside the module**

- `game_versions.game` to `games.code` (1:M)
- `games.active_version_id` to `game_versions.id` (1:M)
- `games.category` to `game_categories.name` (1:M)
- `games.provider_id` to `game_providers.id` (1:M)

**To other modules**

- `game_providers.created_by` to `admins.id` (1:M), module I
- `game_providers.updated_by` to `admins.id` (1:M), module I
- `game_versions.uploaded_by` to `admins.id` (1:M), module I
- `games.created_by` to `admins.id` (1:M), module I
- `games.published_by` to `admins.id` (1:M), module I
- `games.updated_by` to `admins.id` (1:M), module I

**Used by:** module C: `game_completions`, `game_plays`; module D: `reward_transactions`.

A game has many versions, and one of them is its active version. `games.category` refers to the unique name of a category.

## C. Player Activity & Game Progress

What players do in the games: opened games, results, saved games and the history in the profile.

![C. Player Activity & Game Progress](erd/playsphere_erd_module_c_player_activity_game_progress.png)

| Table | Purpose |
|---|---|
| `game_plays` | opened games |
| `game_completions` | completed games |
| `user_game_saves` | saved games of players |
| `activity_log` | history of a player |

**Inside the module**

- `game_completions.play_id` to `game_plays.id` (1:M)

**To other modules**

- `activity_log.user_id` to `users.id` (1:M), module A
- `game_completions.game` to `games.code` (1:M), module B
- `game_completions.user_id` to `users.id` (1:M), module A
- `game_plays.game` to `games.code` (1:M), module B
- `game_plays.user_id` to `users.id` (1:M), module A
- `user_game_saves.user_id` to `users.id` (1:M), module A

`user_game_saves.game` is no foreign key, because the column also stores progress that several games share.

## D. XP, Points & Rewards

`reward_transactions` is the ledger of every change of XP and points. `user_progress` keeps the totals and the level of each player. `vault_items` are the badges that can be bought.

![D. XP, Points & Rewards](erd/playsphere_erd_module_d_xp_points_rewards.png)

| Table | Purpose |
|---|---|
| `user_progress` | XP, points and level |
| `reward_transactions` | ledger of XP and points |
| `vault_items` | badges in the Rewards Vault |

**To other modules**

- `reward_transactions.game` to `games.code` (1:M), module B
- `reward_transactions.user_id` to `users.id` (1:M), module A
- `user_progress.user_id` to `users.id` (1:1), module A

A bought badge is an entry in the ledger whose text `ref` names the item; this is not a foreign key.

## E. Avatar & Achievements

The characters and the achievements, and which player has them.

![E. Avatar & Achievements](erd/playsphere_erd_module_e_avatar_achievements.png)

| Table | Purpose |
|---|---|
| `avatars` | list of characters |
| `avatar_selections` | chosen characters |
| `achievements` | list of achievements |
| `user_achievements` | unlocked achievements |

**Inside the module**

- `avatar_selections.hero` to `avatars.code` (1:M)
- `user_achievements.achievement` to `achievements.code` (1:M)

**To other modules**

- `avatar_selections.user_id` to `users.id` (1:M), module A
- `user_achievements.user_id` to `users.id` (1:M), module A

Two many-to-many relationships: players and avatars through `avatar_selections`, players and achievements through `user_achievements`.

## F. Community & Leaderboard

Posts, comments and likes. The leaderboard has no table: it is calculated from `reward_transactions`, `users`, `user_profiles`, `user_progress` and `avatar_selections`.

![F. Community & Leaderboard](erd/playsphere_erd_module_f_community_leaderboard.png)

| Table | Purpose |
|---|---|
| `community_posts` | posts of players |
| `community_comments` | comments on posts |
| `community_likes` | likes on posts |

**Inside the module**

- `community_comments.post_id` to `community_posts.id` (1:M)
- `community_likes.post_id` to `community_posts.id` (1:M)

**To other modules**

- `community_comments.user_id` to `users.id` (1:M), module A
- `community_likes.user_id` to `users.id` (1:M), module A
- `community_posts.user_id` to `users.id` (1:M), module A

Players and liked posts are many-to-many, through `community_likes`.

## G. Wellness & Daily Challenges

The list of daily challenges, the actions that count once a day, and the mood check-ins.

![G. Wellness & Daily Challenges](erd/playsphere_erd_module_g_wellness_daily_challenges.png)

| Table | Purpose |
|---|---|
| `challenges` | list of daily challenges |
| `activity_days` | actions that count once a day |
| `mood_entries` | mood check-ins |

**To other modules**

- `activity_days.user_id` to `users.id` (1:M), module A
- `mood_entries.user_id` to `users.id` (1:M), module A

A completed challenge is an entry in `reward_transactions` (module D).

## H. Wellness Articles & Approval Workflow

Wellness articles with categories and sources, and every step of the approval.

![H. Wellness Articles & Approval Workflow](erd/playsphere_erd_module_h_wellness_articles_approval_workflow.png)

| Table | Purpose |
|---|---|
| `articles` | wellness articles |
| `article_categories` | categories of articles |
| `article_sources` | sources of articles |
| `article_submission_histories` | steps of the approval |

**Inside the module**

- `article_sources.article_id` to `articles.id` (1:M)
- `article_submission_histories.article_id` to `articles.id` (1:M)
- `articles.category_id` to `article_categories.id` (1:M)

**To other modules**

- `article_submission_histories.admin_id` to `admins.id` (1:M), module I
- `articles.admin_id` to `admins.id` (1:M), module I
- `articles.reviewed_by` to `admins.id` (1:M), module I
- `articles.submitted_by` to `admins.id` (1:M), module I

**Used by:** module I: `admin_notifications`.

An article can refer to three administrators: author, submitter and reviewer.

## I. Administration & Permissions

Administrators, their roles, their actions and their notifications.

![I. Administration & Permissions](erd/playsphere_erd_module_i_administration_permissions.png)

| Table | Purpose |
|---|---|
| `admins` | administrator accounts |
| `admin_roles` | roles of administrators |
| `admin_activity_logs` | what administrators did |
| `admin_notifications` | messages to administrators |

**Inside the module**

- `admin_activity_logs.admin_id` to `admins.id` (1:M)
- `admin_notifications.admin_id` to `admins.id` (1:M)
- `admins.role_id` to `admin_roles.id` (1:M)

**To other modules**

- `admin_notifications.article_id` to `articles.id` (1:M), module H

**Used by:** module H: `article_submission_histories`, `articles`; module B: `game_providers`, `game_versions`, `games`.

Permissions are rules of each role in the program, so there is no table for them.

## J. Laravel System & Supporting Tables

Tables that Laravel needs for itself: open visits and the list of finished database steps.

![J. Laravel System & Supporting Tables](erd/playsphere_erd_module_j_laravel_system_supporting_tables.png)

| Table | Purpose |
|---|---|
| `sessions` | open visits (Laravel) |
| `migrations` | database steps (Laravel) |

`sessions.user_id` can be a player or an administrator, so it has no foreign key.
