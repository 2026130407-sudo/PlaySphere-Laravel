# Entity Relationship Diagram

**The complete ERD** for the report and the presentation, with all 36 tables in ten modules: [master overview](database/erd/playsphere_erd_master_overview.png) and [one diagram for each module](database/playsphere_database_modules.md). The diagrams on this page are a short text version.

![Master ERD overview](database/erd/playsphere_erd_master_overview.png)

## Short version

The database has 36 tables with 45 foreign keys, read from a test database after all 20 migrations on 29 December 2026 and compared with the real database on 2 January 2027: identical. The diagrams show 34 of them; `sessions` and `migrations` belong to Laravel and have no relationships.
GitHub and VS Code (with a Mermaid extension) draw them. All columns are in [DATA_DICTIONARY.md](DATA_DICTIONARY.md).

How to read the lines: `||--o{` means one to many, `||--o|` means one to at most one.

No foreign key connects a player with an administrator: a player is never an administrator, and the other way round. Both sides share the games. Players read articles only through their status.

## Player side

### Games and rewards

```mermaid
erDiagram
    users ||--o| user_progress : "user_id"
    games ||--o{ game_plays : "game"
    users ||--o{ game_plays : "user_id"
    games ||--o{ game_completions : "game"
    game_plays ||--o{ game_completions : "play_id"
    users ||--o{ game_completions : "user_id"
    games ||--o{ reward_transactions : "game"
    users ||--o{ reward_transactions : "user_id"
    achievements ||--o{ user_achievements : "achievement"
    users ||--o{ user_achievements : "user_id"
    users {
        bigint id PK
        char public_id UK
        varchar username UK
        varchar email UK
        tinyint is_active
    }
    user_progress {
        bigint user_id PK, FK
        int xp
        int points
        int ranked_xp
        int level
    }
    games {
        varchar code PK
        varchar title
        varchar goal
        tinyint earns_rewards
    }
    game_plays {
        bigint id PK
        char token UK
        bigint user_id FK
        varchar game FK
        date day
    }
    game_completions {
        bigint id PK
        bigint user_id FK
        bigint play_id FK
        varchar game FK
        bigint score
        enum result
        enum source
        date day
    }
    reward_transactions {
        bigint id PK
        bigint user_id FK
        varchar ref
        enum kind
        varchar game FK
        int xp
        int points
        enum source
        date day
    }
    achievements {
        varchar code PK
        int target
    }
    user_achievements {
        bigint id PK
        bigint user_id FK
        varchar achievement FK
        enum source
    }
    challenges {
        varchar code PK
        varchar title
        smallint target
        int xp
    }
    vault_items {
        int id PK
        varchar name
        int cost
    }
```

### Account, wellness and community

```mermaid
erDiagram
    users ||--o| user_profiles : "user_id"
    users ||--o{ social_accounts : "user_id"
    users ||--o{ mood_entries : "user_id"
    users ||--o{ activity_days : "user_id"
    users ||--o{ activity_log : "user_id"
    avatars ||--o{ avatar_selections : "hero"
    users ||--o{ avatar_selections : "user_id"
    users ||--o{ user_game_saves : "user_id"
    users ||--o| guest_imports : "user_id"
    users ||--o{ community_posts : "user_id"
    community_posts ||--o{ community_comments : "post_id"
    users ||--o{ community_comments : "user_id"
    community_posts ||--o{ community_likes : "post_id"
    users ||--o{ community_likes : "user_id"
    users {
        bigint id PK
        char public_id UK
        varchar username UK
        varchar email UK
        tinyint is_active
    }
    social_accounts {
        bigint id PK
        bigint user_id FK
        varchar provider
        varchar provider_user_id
    }
    password_reset_tokens {
        varchar email PK
    }
    user_profiles {
        bigint user_id PK, FK
    }
    avatars {
        varchar code PK
        varchar name
    }
    mood_entries {
        bigint id PK
        bigint user_id FK
        varchar mood
        tinyint score
        date day
    }
    activity_days {
        bigint id PK
        bigint user_id FK
        enum kind
        date day
    }
    activity_log {
        bigint id PK
        bigint user_id FK
        enum kind
    }
    avatar_selections {
        bigint id PK
        bigint user_id FK
        varchar hero FK
        tinyint is_active
    }
    user_game_saves {
        bigint id PK
        bigint user_id FK
        varchar game
    }
    guest_imports {
        bigint user_id PK, FK
        char guest_id UK
    }
    community_posts {
        bigint id PK
        bigint user_id FK
        varchar body
    }
    community_comments {
        bigint id PK
        bigint post_id FK
        bigint user_id FK
        varchar body
    }
    community_likes {
        bigint id PK
        bigint post_id FK
        bigint user_id FK
    }
```

## Admin side and articles

```mermaid
erDiagram
    admin_roles ||--o{ admins : "role_id"
    admins ||--o{ admin_activity_logs : "admin_id"
    admins ||--o{ admin_notifications : "admin_id"
    articles ||--o{ admin_notifications : "article_id"
    admins ||--o{ articles : "admin_id"
    article_categories ||--o{ articles : "category_id"
    admins ||--o{ articles : "reviewed_by"
    admins ||--o{ articles : "submitted_by"
    articles ||--o{ article_sources : "article_id"
    admins ||--o{ article_submission_histories : "admin_id"
    articles ||--o{ article_submission_histories : "article_id"
    admin_roles {
        bigint id PK
        varchar name UK
    }
    admins {
        bigint id PK
        bigint role_id FK
        varchar name
        varchar email UK
        tinyint is_active
    }
    admin_activity_logs {
        bigint id PK
        bigint admin_id FK
        varchar action
    }
    admin_notifications {
        bigint id PK
        bigint admin_id FK
        bigint article_id FK
        enum type
    }
    article_categories {
        bigint id PK
        varchar name UK
        varchar slug UK
    }
    articles {
        bigint id PK
        bigint category_id FK
        bigint admin_id FK
        varchar slug UK
        varchar title
        json body
        varchar image_path
        enum status
        timestamp published_at
        bigint submitted_by FK
        bigint reviewed_by FK
    }
    article_sources {
        bigint id PK
        bigint article_id FK
        varchar title
    }
    article_submission_histories {
        bigint id PK
        bigint article_id FK
        bigint admin_id FK
        enum action
        text note
    }
```

### Game Management

```mermaid
erDiagram
    game_versions ||--o{ games : "active_version_id"
    game_categories ||--o{ games : "category"
    admins ||--o{ games : "created_by"
    game_providers ||--o{ games : "provider_id"
    admins ||--o{ games : "published_by"
    admins ||--o{ games : "updated_by"
    games ||--o{ game_versions : "game"
    admins ||--o{ game_versions : "uploaded_by"
    admins ||--o{ game_providers : "created_by"
    admins ||--o{ game_providers : "updated_by"
    games {
        varchar code PK
        varchar title
        varchar source
        varchar status
        varchar category FK
        bigint active_version_id FK
        bigint provider_id FK
        tinyint earns_rewards
    }
    game_categories {
        bigint id PK
        varchar name UK
    }
    game_versions {
        bigint id PK
        varchar game FK
        int number
        varchar status
        varchar folder UK
        char zip_sha256
    }
    game_providers {
        bigint id PK
        varchar name
        varchar domain UK
        tinyint is_active
    }
    admins {
        bigint id PK
    }
```

## All foreign keys

| Table | Column | Points to | When the other row is deleted |
|---|---|---|---|
| `activity_days` | `user_id` | `users.id` | this row is deleted too |
| `activity_log` | `user_id` | `users.id` | this row is deleted too |
| `admin_activity_logs` | `admin_id` | `admins.id` | the column becomes empty |
| `admin_notifications` | `admin_id` | `admins.id` | this row is deleted too |
| `admin_notifications` | `article_id` | `articles.id` | this row is deleted too |
| `admins` | `role_id` | `admin_roles.id` | not allowed |
| `article_sources` | `article_id` | `articles.id` | this row is deleted too |
| `article_submission_histories` | `admin_id` | `admins.id` | the column becomes empty |
| `article_submission_histories` | `article_id` | `articles.id` | not allowed |
| `articles` | `admin_id` | `admins.id` | the column becomes empty |
| `articles` | `category_id` | `article_categories.id` | not allowed |
| `articles` | `reviewed_by` | `admins.id` | the column becomes empty |
| `articles` | `submitted_by` | `admins.id` | the column becomes empty |
| `avatar_selections` | `hero` | `avatars.code` | not allowed |
| `avatar_selections` | `user_id` | `users.id` | this row is deleted too |
| `community_comments` | `post_id` | `community_posts.id` | this row is deleted too |
| `community_comments` | `user_id` | `users.id` | this row is deleted too |
| `community_likes` | `post_id` | `community_posts.id` | this row is deleted too |
| `community_likes` | `user_id` | `users.id` | this row is deleted too |
| `community_posts` | `user_id` | `users.id` | this row is deleted too |
| `game_completions` | `game` | `games.code` | not allowed |
| `game_completions` | `play_id` | `game_plays.id` | the column becomes empty |
| `game_completions` | `user_id` | `users.id` | this row is deleted too |
| `game_plays` | `game` | `games.code` | not allowed |
| `game_plays` | `user_id` | `users.id` | this row is deleted too |
| `game_providers` | `created_by` | `admins.id` | the column becomes empty |
| `game_providers` | `updated_by` | `admins.id` | the column becomes empty |
| `game_versions` | `game` | `games.code` | not allowed |
| `game_versions` | `uploaded_by` | `admins.id` | the column becomes empty |
| `games` | `active_version_id` | `game_versions.id` | not allowed |
| `games` | `category` | `game_categories.name` | not allowed |
| `games` | `created_by` | `admins.id` | the column becomes empty |
| `games` | `provider_id` | `game_providers.id` | not allowed |
| `games` | `published_by` | `admins.id` | the column becomes empty |
| `games` | `updated_by` | `admins.id` | the column becomes empty |
| `guest_imports` | `user_id` | `users.id` | this row is deleted too |
| `mood_entries` | `user_id` | `users.id` | this row is deleted too |
| `reward_transactions` | `game` | `games.code` | not allowed |
| `reward_transactions` | `user_id` | `users.id` | this row is deleted too |
| `social_accounts` | `user_id` | `users.id` | this row is deleted too |
| `user_achievements` | `achievement` | `achievements.code` | not allowed |
| `user_achievements` | `user_id` | `users.id` | this row is deleted too |
| `user_game_saves` | `user_id` | `users.id` | this row is deleted too |
| `user_profiles` | `user_id` | `users.id` | this row is deleted too |
| `user_progress` | `user_id` | `users.id` | this row is deleted too |
