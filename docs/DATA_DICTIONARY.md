# Data Dictionary

**Database:** `playsphere_laravel`, MySQL 8, UTF-8 (`utf8mb4`)  
**Made from:** a test database after all 20 migrations, read on 29 December 2026: 36 tables, 45 foreign keys. An existing database gets newer tables with `php artisan migrate`

Times are stored in UTC. A column called `day` is a day in Malaysia (Asia/Kuala_Lumpur). `PK` = primary key, `FK` = foreign key, `UQ` = no two rows may have the same value.

## Player accounts

### `users`

One player account.

| Column | Type | Empty? | Default | Key | Notes |
|---|---|---|---|---|---|
| `id` | bigint unsigned | no |  | PK | counts up |
| `public_id` | char(16) | no |  | UQ | used in the browser instead of the account number |
| `username` | varchar(16) | no |  | UQ |  |
| `email` | varchar(190) | yes |  | UQ | empty: the provider gave no confirmed address |
| `password` | varchar(255) | yes |  |  | empty: logs in only with a provider |
| `is_active` | tinyint(1) | no | `1` |  |  |
| `last_login_at` | datetime(3) | yes |  |  |  |
| `created_at` | datetime(3) | no |  |  |  |
| `updated_at` | datetime(3) | yes |  |  |  |

### `social_accounts`

Google, Facebook and Apple logins of the players. No access tokens.

| Column | Type | Empty? | Default | Key | Notes |
|---|---|---|---|---|---|
| `id` | bigint unsigned | no |  | PK | counts up |
| `user_id` | bigint unsigned | no |  | FK → `users.id` | deleted together with it |
| `provider` | varchar(20) | no |  |  |  |
| `provider_user_id` | varchar(191) | no |  |  |  |
| `provider_email` | varchar(190) | yes |  |  | only shown to the player; never used to find an account |
| `created_at` | datetime(3) | no |  |  |  |
| `updated_at` | datetime(3) | no |  |  |  |

Only one row for each combination of: `provider`, `provider_user_id`.

Only one row for each combination of: `user_id`, `provider`.

### `password_reset_tokens`

Open requests for a new player password (only a hash of the token).

| Column | Type | Empty? | Default | Key | Notes |
|---|---|---|---|---|---|
| `email` | varchar(190) | no |  | PK |  |
| `token` | varchar(255) | no |  |  |  |
| `created_at` | timestamp | yes |  |  |  |

### `user_profiles`

Biography, personal details, privacy and settings of a player.

| Column | Type | Empty? | Default | Key | Notes |
|---|---|---|---|---|---|
| `user_id` | bigint unsigned | no |  | PK, FK → `users.id` | deleted together with it |
| `bio` | varchar(200) | no | `''` |  |  |
| `full_name` | varchar(60) | no | `''` |  |  |
| `birth_date` | date | yes |  |  |  |
| `gender` | varchar(20) | no | `''` |  |  |
| `show_leaderboard` | tinyint(1) | no | `1` |  |  |
| `show_community` | tinyint(1) | no | `1` |  |  |
| `preferences` | json | no |  |  | settings and own goals; nothing here gives XP |
| `updated_at` | datetime(3) | no |  |  |  |

### `user_progress`

Current totals of a player, always equal to the sum of the rewards.

| Column | Type | Empty? | Default | Key | Notes |
|---|---|---|---|---|---|
| `user_id` | bigint unsigned | no |  | PK, FK → `users.id` | player cannot be deleted while this exists |
| `xp` | int unsigned | no | `0` |  | sum of reward_transactions.xp |
| `points` | int unsigned | no | `0` |  | sum of reward_transactions.points, never below 0 |
| `ranked_xp` | int unsigned | no | `0` |  | xp without imported guest progress |
| `level` | int unsigned | yes |  |  | calculated by MySQL |
| `updated_at` | datetime(3) | no |  |  |  |

## Catalogue

### `games`

All games: the 24 built-in ones with their score limits, and those added in Game Management.

| Column | Type | Empty? | Default | Key | Notes |
|---|---|---|---|---|---|
| `code` | varchar(40) | no |  | PK | for built-in games also the file name in public/arcade |
| `title` | varchar(60) | no |  |  |  |
| `category` | varchar(30) | no |  | FK → `game_categories.name` | cannot be deleted while in use |
| `duration` | varchar(20) | no |  |  | text, for example 5-10 min |
| `description` | varchar(255) | no |  |  |  |
| `controls` | varchar(1000) | no |  |  |  |
| `goal` | varchar(255) | no |  |  | the event that counts as a completed game |
| `earns_rewards` | tinyint(1) | no | `1` |  | only possible for built-in games with a checked result |
| `min_score` | bigint unsigned | no | `0` |  |  |
| `max_score` | bigint unsigned | no | `0` |  |  |
| `multiplayer` | varchar(60) | yes |  |  |  |
| `position` | smallint unsigned | no |  |  |  |
| `source` | varchar(10) | no | `builtin` |  | builtin, upload or external |
| `status` | varchar(12) | no | `published` |  | draft, validating, failed, ready, published, unpublished, archived |
| `difficulty` | varchar(10) | yes |  |  | easy, medium, hard |
| `full_description` | text | yes |  |  |  |
| `tags` | varchar(255) | yes |  |  | with commas |
| `cover_path` | varchar(255) | yes |  |  | empty: the picture in public/assets/images/games |
| `picture_path` | varchar(255) | yes |  |  | optional picture under "Help" |
| `active_version_id` | bigint unsigned | yes |  | FK → `game_versions.id` | the version players get |
| `provider_id` | bigint unsigned | yes |  | FK → `game_providers.id` | cannot be deleted while in use |
| `external_url` | varchar(500) | yes |  |  |  |
| `embed_title` | varchar(100) | yes |  |  | title of the frame |
| `embed_checked_at` | timestamp | yes |  |  | when somebody confirmed that the external game is visible |
| `completion_verified` | tinyint(1) | no | `0` |  | 1: the server can check the result |
| `reward_xp` | smallint unsigned | yes |  |  | empty: 150 |
| `reward_points` | smallint unsigned | yes |  |  | empty: 75 |
| `created_by` | bigint unsigned | yes |  | FK → `admins.id` | emptied when it is deleted |
| `updated_by` | bigint unsigned | yes |  | FK → `admins.id` | emptied when it is deleted |
| `published_by` | bigint unsigned | yes |  | FK → `admins.id` | emptied when it is deleted |
| `published_at` | timestamp | yes |  |  |  |
| `created_at` | timestamp | yes |  |  |  |
| `updated_at` | timestamp | yes |  |  |  |
| `deleted_at` | timestamp | yes |  |  | set: deleted, can be restored |

A rule of the database (`games_reward_check`) allows `earns_rewards` only for built-in games with `completion_verified`.

### `game_categories`

Categories of the Game Library.

| Column | Type | Empty? | Default | Key | Notes |
|---|---|---|---|---|---|
| `id` | bigint unsigned | no |  | PK | counts up |
| `name` | varchar(30) | no |  | UQ |  |
| `created_at` | timestamp | yes |  |  |  |
| `updated_at` | timestamp | yes |  |  |  |

### `game_versions`

Every uploaded ZIP file of a game. Number and game together exist only once.

| Column | Type | Empty? | Default | Key | Notes |
|---|---|---|---|---|---|
| `id` | bigint unsigned | no |  | PK | counts up |
| `game` | varchar(40) | no |  | FK → `games.code` | cannot be deleted while in use |
| `number` | int unsigned | no |  |  | 1, 2, 3 … for each game |
| `status` | varchar(12) | no |  |  | validating, ready, failed, removed |
| `folder` | varchar(80) | yes |  | UQ | folder in storage/app/private/games/packages |
| `file_name` | varchar(150) | no |  |  | name of the ZIP file |
| `zip_bytes` | bigint unsigned | no |  |  |  |
| `zip_sha256` | char(64) | no |  |  |  |
| `file_count` | int unsigned | no | `0` |  |  |
| `unpacked_bytes` | bigint unsigned | no | `0` |  |  |
| `entry` | varchar(240) | yes |  |  | start page inside the ZIP file |
| `summary` | json | yes |  |  | number of files of each type |
| `problems` | json | yes |  |  | why it was refused |
| `uploaded_by` | bigint unsigned | yes |  | FK → `admins.id` | emptied when it is deleted |
| `checked_at` | timestamp | yes |  |  |  |
| `created_at` | timestamp | yes |  |  |  |
| `updated_at` | timestamp | yes |  |  |  |

### `game_providers`

Websites whose games may be shown in a frame.

| Column | Type | Empty? | Default | Key | Notes |
|---|---|---|---|---|---|
| `id` | bigint unsigned | no |  | PK | counts up |
| `name` | varchar(60) | no |  |  |  |
| `domain` | varchar(190) | no |  | UQ | exact name of the website |
| `is_active` | tinyint(1) | no | `1` |  | 0: its games are not shown |
| `created_by` | bigint unsigned | yes |  | FK → `admins.id` | emptied when it is deleted |
| `updated_by` | bigint unsigned | yes |  | FK → `admins.id` | emptied when it is deleted |
| `created_at` | timestamp | yes |  |  |  |
| `updated_at` | timestamp | yes |  |  |  |

### `challenges`

The 5 daily challenges.

| Column | Type | Empty? | Default | Key | Notes |
|---|---|---|---|---|---|
| `code` | varchar(20) | no |  | PK |  |
| `title` | varchar(60) | no |  |  |  |
| `description` | varchar(255) | no |  |  |  |
| `metric` | varchar(20) | no |  |  | what is counted today: mood, completions, distinct_games, hero, social |
| `target` | smallint unsigned | no |  |  |  |
| `xp` | int unsigned | no |  |  |  |
| `position` | smallint unsigned | no |  |  |  |

### `achievements`

The 6 achievements.

| Column | Type | Empty? | Default | Key | Notes |
|---|---|---|---|---|---|
| `code` | varchar(30) | no |  | PK |  |
| `description` | varchar(255) | no |  |  |  |
| `metric` | varchar(20) | no |  |  | level, games, quests, xp, posts or distinct_games |
| `target` | int unsigned | no |  |  |  |
| `position` | smallint unsigned | no |  |  |  |

### `avatars`

The 40 characters.

| Column | Type | Empty? | Default | Key | Notes |
|---|---|---|---|---|---|
| `code` | varchar(20) | no |  | PK | also the file name of the artwork |
| `name` | varchar(40) | no |  |  |  |
| `role` | varchar(40) | no |  |  |  |
| `category` | varchar(20) | no |  |  |  |
| `default_realm` | varchar(20) | no |  |  |  |
| `position` | smallint unsigned | no |  |  |  |

### `vault_items`

The 8 badges of the Rewards Vault.

| Column | Type | Empty? | Default | Key | Notes |
|---|---|---|---|---|---|
| `id` | int unsigned | no |  | PK |  |
| `name` | varchar(60) | no |  |  |  |
| `cost` | int unsigned | no |  |  |  |

## Player activity

### `game_plays`

A ticket for every opened game; a result is only accepted with one.

| Column | Type | Empty? | Default | Key | Notes |
|---|---|---|---|---|---|
| `id` | bigint unsigned | no |  | PK | counts up |
| `token` | char(22) | no |  | UQ | ticket the browser needs to report a result |
| `user_id` | bigint unsigned | no |  | FK → `users.id` | player cannot be deleted while this exists |
| `game` | varchar(40) | no |  | FK → `games.code` | cannot be deleted while used |
| `counted` | tinyint(1) | no |  |  | 0 = same game reopened within two minutes |
| `day` | date | no |  |  |  |
| `started_at` | datetime(3) | no |  |  |  |

### `game_completions`

Every accepted result.

| Column | Type | Empty? | Default | Key | Notes |
|---|---|---|---|---|---|
| `id` | bigint unsigned | no |  | PK | counts up |
| `user_id` | bigint unsigned | no |  | FK → `users.id` | player cannot be deleted while this exists |
| `play_id` | bigint unsigned | yes |  | FK → `game_plays.id` | empty for imported records; emptied when it is deleted |
| `event_no` | int unsigned | yes |  |  |  |
| `game` | varchar(40) | no |  | FK → `games.code` | cannot be deleted while used |
| `score` | bigint unsigned | no | `0` |  |  |
| `seconds` | int unsigned | no | `0` |  |  |
| `result` | enum('reward', 'repeat', 'cap') | no |  |  |  |
| `source` | enum('server', 'import') | no | `server` |  |  |
| `day` | date | no |  |  |  |
| `created_at` | datetime(3) | no |  |  |  |

Only one row for each combination of: `play_id`, `event_no`.

### `reward_transactions`

The ledger: every XP and point ever given or spent.

| Column | Type | Empty? | Default | Key | Notes |
|---|---|---|---|---|---|
| `id` | bigint unsigned | no |  | PK | counts up |
| `user_id` | bigint unsigned | no |  | FK → `users.id` | player cannot be deleted while this exists |
| `ref` | varchar(60) | no |  |  | what was rewarded, e.g. game:2048:2026-12-28 |
| `kind` | enum('game', 'quest', 'mood', 'post', 'vault') | no |  |  |  |
| `game` | varchar(40) | yes |  | FK → `games.code` | cannot be deleted while used |
| `label` | varchar(100) | no |  |  |  |
| `xp` | int unsigned | no |  |  |  |
| `points` | int | no |  |  |  |
| `source` | enum('server', 'import') | no | `server` |  | server = checked while playing, import = worked out again from guest records |
| `day` | date | no |  |  |  |
| `created_at` | datetime(3) | no |  |  |  |

Only one row for each combination of: `user_id`, `ref`.

Checked by MySQL: `((points >= 0) or (kind = 'vault'))`.

### `user_achievements`

Unlocked achievements.

| Column | Type | Empty? | Default | Key | Notes |
|---|---|---|---|---|---|
| `id` | bigint unsigned | no |  | PK | counts up |
| `user_id` | bigint unsigned | no |  | FK → `users.id` | player cannot be deleted while this exists |
| `achievement` | varchar(30) | no |  | FK → `achievements.code` | cannot be deleted while used |
| `source` | enum('server', 'import') | no | `server` |  |  |
| `unlocked_at` | datetime(3) | yes |  |  | empty when the original date is unknown |

Only one row for each combination of: `user_id`, `achievement`.

### `mood_entries`

Mood check-ins.

| Column | Type | Empty? | Default | Key | Notes |
|---|---|---|---|---|---|
| `id` | bigint unsigned | no |  | PK | counts up |
| `user_id` | bigint unsigned | no |  | FK → `users.id` | player cannot be deleted while this exists |
| `mood` | varchar(20) | no |  |  |  |
| `score` | tinyint unsigned | no |  |  |  |
| `day` | date | no |  |  |  |
| `created_at` | datetime(3) | no |  |  |  |

### `activity_days`

Days on which a player changed hero or was social (for daily challenges).

| Column | Type | Empty? | Default | Key | Notes |
|---|---|---|---|---|---|
| `id` | bigint unsigned | no |  | PK | counts up |
| `user_id` | bigint unsigned | no |  | FK → `users.id` | player cannot be deleted while this exists |
| `kind` | enum('hero', 'social') | no |  |  |  |
| `day` | date | no |  |  |  |

Only one row for each combination of: `user_id`, `kind`, `day`.

### `activity_log`

Short messages in "Recent activity".

| Column | Type | Empty? | Default | Key | Notes |
|---|---|---|---|---|---|
| `id` | bigint unsigned | no |  | PK | counts up |
| `user_id` | bigint unsigned | no |  | FK → `users.id` | player cannot be deleted while this exists |
| `kind` | enum('ach', 'level', 'avatar') | no |  |  |  |
| `label` | varchar(120) | no |  |  |  |
| `created_at` | datetime(3) | no |  |  |  |

### `avatar_selections`

Chosen look of each character; one is the current one.

| Column | Type | Empty? | Default | Key | Notes |
|---|---|---|---|---|---|
| `id` | bigint unsigned | no |  | PK | counts up |
| `user_id` | bigint unsigned | no |  | FK → `users.id` | player cannot be deleted while this exists |
| `hero` | varchar(20) | no |  | FK → `avatars.code` | cannot be deleted while used |
| `aura` | varchar(20) | no | `''` |  |  |
| `realm` | varchar(20) | no |  |  |  |
| `is_active` | tinyint(1) | yes |  |  | 1 = current hero, empty = saved look only |
| `updated_at` | datetime(3) | no |  |  |  |

Only one row for each combination of: `user_id`, `hero`.

Only one row for each combination of: `user_id`, `is_active`.

### `user_game_saves`

Saved state of the games.

| Column | Type | Empty? | Default | Key | Notes |
|---|---|---|---|---|---|
| `id` | bigint unsigned | no |  | PK | counts up |
| `user_id` | bigint unsigned | no |  | FK → `users.id` | player cannot be deleted while this exists |
| `game` | varchar(40) | no |  |  |  |
| `revision` | int unsigned | no |  |  |  |
| `data` | mediumtext | no |  |  | JSON object: storage key to text; never proof of XP |
| `updated_at` | datetime(3) | no |  |  |  |

Only one row for each combination of: `user_id`, `game`.

Checked by MySQL: `json_valid(data)`.

### `guest_imports`

Proof that guest progress was added once.

| Column | Type | Empty? | Default | Key | Notes |
|---|---|---|---|---|---|
| `user_id` | bigint unsigned | no |  | PK, FK → `users.id` | one import per account; deleted together with it |
| `guest_id` | char(32) | no |  | UQ | one account per guest profile |
| `summary` | json | no |  |  |  |
| `created_at` | datetime(3) | no |  |  |  |

## Community

### `community_posts`

Posts of players.

| Column | Type | Empty? | Default | Key | Notes |
|---|---|---|---|---|---|
| `id` | bigint unsigned | no |  | PK | counts up |
| `user_id` | bigint unsigned | no |  | FK → `users.id` | deleted together with it |
| `body` | varchar(500) | no |  |  |  |
| `created_at` | datetime(3) | no |  |  |  |
| `edited_at` | datetime(3) | yes |  |  |  |

### `community_comments`

Comments on posts.

| Column | Type | Empty? | Default | Key | Notes |
|---|---|---|---|---|---|
| `id` | bigint unsigned | no |  | PK | counts up |
| `post_id` | bigint unsigned | no |  | FK → `community_posts.id` | deleted together with it |
| `user_id` | bigint unsigned | no |  | FK → `users.id` | deleted together with it |
| `body` | varchar(200) | no |  |  |  |
| `created_at` | datetime(3) | no |  |  |  |

### `community_likes`

Likes, one per player and post.

| Column | Type | Empty? | Default | Key | Notes |
|---|---|---|---|---|---|
| `id` | bigint unsigned | no |  | PK | counts up |
| `post_id` | bigint unsigned | no |  | FK → `community_posts.id` | deleted together with it |
| `user_id` | bigint unsigned | no |  | FK → `users.id` | deleted together with it |
| `created_at` | datetime(3) | no |  |  |  |

Only one row for each combination of: `post_id`, `user_id`.

## Administration

### `admin_roles`

Super Admin, Admin and Moderator.

| Column | Type | Empty? | Default | Key | Notes |
|---|---|---|---|---|---|
| `id` | bigint unsigned | no |  | PK | counts up |
| `name` | varchar(50) | no |  | UQ |  |
| `description` | varchar(255) | yes |  |  |  |
| `created_at` | timestamp | yes |  |  |  |
| `updated_at` | timestamp | yes |  |  |  |

### `admins`

Administrator accounts.

| Column | Type | Empty? | Default | Key | Notes |
|---|---|---|---|---|---|
| `id` | bigint unsigned | no |  | PK | counts up |
| `role_id` | bigint unsigned | no |  | FK → `admin_roles.id` | cannot be deleted while used |
| `name` | varchar(100) | no |  |  |  |
| `email` | varchar(190) | no |  | UQ |  |
| `password` | varchar(255) | no |  |  |  |
| `is_active` | tinyint(1) | no | `1` |  |  |
| `remember_token` | varchar(100) | yes |  |  |  |
| `last_login_at` | timestamp | yes |  |  |  |
| `created_at` | timestamp | yes |  |  |  |
| `updated_at` | timestamp | yes |  |  |  |

### `admin_activity_logs`

What administrators did; entries are never changed.

| Column | Type | Empty? | Default | Key | Notes |
|---|---|---|---|---|---|
| `id` | bigint unsigned | no |  | PK | counts up |
| `admin_id` | bigint unsigned | yes |  | FK → `admins.id` | emptied when it is deleted |
| `action` | varchar(50) | no |  |  |  |
| `subject_type` | varchar(50) | no |  |  |  |
| `subject_id` | bigint unsigned | yes |  |  |  |
| `subject_code` | varchar(40) | yes |  |  | code of a game |
| `description` | varchar(255) | no |  |  |  |
| `created_at` | timestamp | yes |  |  |  |

### `admin_notifications`

Messages to administrators.

| Column | Type | Empty? | Default | Key | Notes |
|---|---|---|---|---|---|
| `id` | bigint unsigned | no |  | PK | counts up |
| `admin_id` | bigint unsigned | no |  | FK → `admins.id` | deleted together with it |
| `article_id` | bigint unsigned | no |  | FK → `articles.id` | deleted together with it |
| `type` | enum('submission_received', 'review_needed', 'returned', 'approved', 'unpublished') | no |  |  |  |
| `message` | varchar(255) | no |  |  |  |
| `read_at` | timestamp | yes |  |  |  |
| `created_at` | timestamp | yes |  |  |  |

## Articles

### `article_categories`

Categories of wellness articles.

| Column | Type | Empty? | Default | Key | Notes |
|---|---|---|---|---|---|
| `id` | bigint unsigned | no |  | PK | counts up |
| `name` | varchar(60) | no |  | UQ |  |
| `slug` | varchar(80) | no |  | UQ |  |
| `created_at` | timestamp | yes |  |  |  |
| `updated_at` | timestamp | yes |  |  |  |

### `articles`

Wellness articles with their status.

| Column | Type | Empty? | Default | Key | Notes |
|---|---|---|---|---|---|
| `id` | bigint unsigned | no |  | PK | counts up |
| `category_id` | bigint unsigned | no |  | FK → `article_categories.id` | cannot be deleted while used |
| `admin_id` | bigint unsigned | yes |  | FK → `admins.id` | emptied when it is deleted |
| `slug` | varchar(120) | no |  | UQ |  |
| `title` | varchar(150) | no |  |  |  |
| `intro` | varchar(500) | no |  |  |  |
| `body` | json | no |  |  |  |
| `image_path` | varchar(120) | yes |  |  |  |
| `status` | enum('draft', 'pending', 'returned', 'published') | no | `draft` |  |  |
| `published_at` | timestamp | yes |  |  |  |
| `submitted_by` | bigint unsigned | yes |  | FK → `admins.id` | emptied when it is deleted |
| `submitted_at` | timestamp | yes |  |  |  |
| `reviewed_by` | bigint unsigned | yes |  | FK → `admins.id` | emptied when it is deleted |
| `reviewed_at` | timestamp | yes |  |  |  |
| `review_note` | text | yes |  |  |  |
| `deleted_at` | timestamp | yes |  |  |  |
| `created_at` | timestamp | yes |  |  |  |
| `updated_at` | timestamp | yes |  |  |  |

### `article_sources`

Sources of an article.

| Column | Type | Empty? | Default | Key | Notes |
|---|---|---|---|---|---|
| `id` | bigint unsigned | no |  | PK | counts up |
| `article_id` | bigint unsigned | no |  | FK → `articles.id` | deleted together with it |
| `title` | varchar(200) | no |  |  |  |
| `url` | varchar(500) | no |  |  |  |
| `position` | tinyint unsigned | no | `1` |  |  |
| `created_at` | timestamp | yes |  |  |  |
| `updated_at` | timestamp | yes |  |  |  |

Only one row for each combination of: `article_id`, `position`.

### `article_submission_histories`

Every submission and review; entries are never changed.

| Column | Type | Empty? | Default | Key | Notes |
|---|---|---|---|---|---|
| `id` | bigint unsigned | no |  | PK | counts up |
| `article_id` | bigint unsigned | no |  | FK → `articles.id` | cannot be deleted while used |
| `admin_id` | bigint unsigned | yes |  | FK → `admins.id` | emptied when it is deleted |
| `action` | enum('submitted', 'resubmitted', 'returned', 'approved', 'unpublished') | no |  |  |  |
| `note` | text | yes |  |  |  |
| `created_at` | timestamp | yes |  |  |  |

## Framework

### `sessions`

Logged-in browsers of players and administrators.

| Column | Type | Empty? | Default | Key | Notes |
|---|---|---|---|---|---|
| `id` | varchar(255) | no |  | PK |  |
| `user_id` | bigint unsigned | yes |  |  |  |
| `ip_address` | varchar(45) | yes |  |  |  |
| `user_agent` | text | yes |  |  |  |
| `payload` | longtext | no |  |  |  |
| `last_activity` | int | no |  |  |  |

### `migrations`

List of the table changes that Laravel has made.

| Column | Type | Empty? | Default | Key | Notes |
|---|---|---|---|---|---|
| `id` | int unsigned | no |  | PK | counts up |
| `migration` | varchar(255) | no |  |  |  |
| `batch` | int | no |  |  |  |
