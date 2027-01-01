# System Architecture

```mermaid
flowchart LR
    P[Player's browser] -->|pages| R1[routes/player.php]
    P -->|/api/... JSON| R1
    G[Game in a frame] -->|goal reached| P
    A[Administrator's browser] --> R2[routes/admin.php]
    R1 --> M1[Middleware: login, page token, limits]
    R2 --> M2[Middleware: login, role]
    M1 --> S1[Player services]
    M2 --> S2[Admin services and policies]
    S1 --> DB[(MySQL playsphere_laravel)]
    S2 --> DB
    S2 --> F[Private folder: article pictures]
    S2 --> PDF[PDF files]
```

## The parts

| Part | Built with |
|---|---|
| Server | PHP 8.3 and Laravel 13: routes, login, rules, pages, PDF |
| Database | MySQL 8, 36 tables in ten modules: [DATABASE_ERD.md](DATABASE_ERD.md) |
| Player pages | Blade, CSS and JavaScript without a framework; changes go through `/api` as JSON |
| Admin pages | Blade and Tailwind CSS, built with Vite |
| Games | 24 HTML files in `public/arcade`, each shown in a frame. `ps-bridge.js` is the only connection to PlaySphere |

| Modules for players | Modules for administrators |
|---|---|
| Home, About, Contact | Dashboard and notifications |
| Accounts: registration, login, Google, password reset | Articles, categories, My Submissions |
| Games and Immersive Mode | Review Queue with approval |
| Profile with dashboard, Avatar Studio, mood | Game Management |
| Daily Challenges, Achievements, Rewards Vault | Users (read only) |
| Community and Leaderboard | Reports, PDF export, Activity Log |
| Play & Learn, Wellness Articles | Administrators and roles |

## Two sides, one application

- One browser can be logged in as a player and as an administrator at the same time. Laravel calls this two *guards*: `player` (table `users`) and `admin` (table `admins`). Logging out of one keeps the other.
- An administrator account cannot log in as a player, and the other way round.
- Articles connect both sides: administrators write and approve, players see only what is published.

## Way of a game reward

1. The player opens a game. The page asks the server for a ticket (`POST /api/game/open`).
2. The game runs in a frame and tells the page when its goal is reached.
3. The page sends ticket, score and event number (`POST /api/game/complete`).
4. The server checks the claim, decides the reward and writes it to the ledger in one transaction.
5. The page shows the numbers from the server's answer.

## Where rules live

| Question | File |
|---|---|
| How much XP, which limits | `config/playsphere.php` |
| Who may do what in the admin side | `app/Enums/RoleName.php`, `app/Policies` |
| Steps of an article | `app/Services/ArticleWorkflow.php` |
| Changing XP and points | only `app/Services/Player/Progress.php` |
| What a day is | `app/Support/Clock.php` (Malaysia) |

## Pages

Player pages receive the state of the player as JSON inside the page, so they show the right numbers at once. All later changes go through `/api`. Admin pages are ordinary forms; a small script adds helpers such as the question before deleting and more lines for sources.
