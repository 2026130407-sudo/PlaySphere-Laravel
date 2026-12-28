# Laravel Application Structure

PlaySphere is **one** Laravel application. There is no second PHP server and no link to the folders of the old projects.

## Folders

| Folder | Content |
|---|---|
| `app/Http/Controllers/Player`, `Admin` | 6 and 12 controllers: receive a request, call a service, answer |
| `app/Http/Requests` | Check the fields of forms |
| `app/Http/Middleware` | Checks before a request reaches a controller: login, blocked accounts, page token, safe headers |
| `app/Services/Player` | Rules of the player side: accounts, rewards, challenges, saved games, community, leaderboard, imports |
| `app/Services` | Rules of the admin side: workflow, reports, pictures, PDF, log |
| `app/Policies`, `app/Enums` | Who may do what; fixed lists such as roles and article states |
| `app/Models` | 22 classes for the tables |
| `app/Console/Commands` | `admin:create-super` and `players:import` |
| `config/playsphere.php` | Numbers and rules of the game world |
| `database/migrations`, `seeders`, `data` | Tables and first content |
| `resources/views/player`, `admin` | Pages (Blade) |
| `resources/js`, `resources/css` | Scripts and styles of the admin side, built with Vite |
| `public/js`, `public/css` | Scripts and styles of the player side |
| `public/arcade` | The 24 games and `ps-bridge.js`, which reports a win to the page |
| `public/assets` | Pictures; the covers of the games are in `images/games` |
| `routes/player.php`, `routes/admin.php` | All addresses |
| `tests` | Automatic tests |
| `setup`, `start-playsphere.bat` | Setup and start on Windows |

## Way of a request

1. `public/index.php` starts Laravel.
2. The route decides which middleware runs: for example `auth:admin`, `active` and `can:review-articles`.
3. A form request checks the fields.
4. The controller calls a service. The service locks the rows it changes and saves everything together or nothing.
5. The answer is a page (Blade), JSON for the player pages, a PDF, or a redirect with a message.

## Addresses

Read from the running program on 29 December 2026: **96 routes, none twice**. The project prompt speaks of 80; the running program has 96.

- `/admin` and `/dashboard` only lead to another page. `/{page}.html` leads old addresses to the new ones.
- `/profile` is open for everyone: a guest sees the progress of their own browser, never data of an account.
- Every address that changes data of a player or an administrator needs a login. Open for everyone are only registration, login, the community list, the leaderboard and the password reset, all with limits.

### Player side: pages (17)

| Method | Address | Program part | Who |
|---|---|---|---|
| GET | `/` | Shows a page | Everyone |
| GET | `/about` | Shows a page | Everyone |
| GET | `/articles` | `ArticleController@index` | Everyone |
| GET | `/articles/{slug}` | `ArticleController@show` | Everyone |
| GET | `/articles/{slug}/image` | `ArticleController@image` | Everyone |
| GET | `/community` | `PageController@community` | Everyone |
| all | `/dashboard` | Leads to `/profile` | Everyone |
| GET | `/forgot-password` | `PasswordResetController@request` | Everyone |
| POST | `/forgot-password` | `PasswordResetController@email` | Everyone |
| GET | `/games` | Shows a page | Everyone |
| GET | `/learn` | Shows a page | Everyone |
| GET | `/login` | Shows a page | Everyone |
| GET | `/profile` | Shows a page | Everyone |
| GET | `/register` | Shows a page | Everyone |
| POST | `/reset-password` | `PasswordResetController@reset` | Everyone |
| GET | `/reset-password/{token}` | `PasswordResetController@form` | Everyone |
| GET | `/{page}.html` | `PageController@old` | Everyone |

### Player side: data (`/api`) (27)

| Method | Address | Program part | Who |
|---|---|---|---|
| POST | `/api/auth/login` | `AccountController@login` | Everyone |
| POST | `/api/auth/logout` | `AccountController@logout` | Logged-in player |
| POST | `/api/auth/password` | `AccountController@password` | Logged-in player |
| POST | `/api/auth/register` | `AccountController@register` | Everyone |
| POST | `/api/avatar/save` | `AccountController@avatar` | Logged-in player |
| POST | `/api/community/comment` | `CommunityController@comment` | Logged-in player |
| POST | `/api/community/deleteComment` | `CommunityController@deleteComment` | Logged-in player |
| POST | `/api/community/deletePost` | `CommunityController@deletePost` | Logged-in player |
| POST | `/api/community/editPost` | `CommunityController@edit` | Logged-in player |
| POST | `/api/community/like` | `CommunityController@like` | Logged-in player |
| GET | `/api/community/list` | `CommunityController@index` | Everyone |
| POST | `/api/community/post` | `CommunityController@post` | Logged-in player |
| POST | `/api/game/complete` | `PlayController@complete` | Logged-in player |
| POST | `/api/game/open` | `PlayController@open` | Logged-in player |
| POST | `/api/import/preview` | `PlayController@previewImport` | Logged-in player |
| POST | `/api/import/run` | `PlayController@import` | Logged-in player |
| GET | `/api/leaderboard` | `PlayController@leaderboard` | Everyone |
| POST | `/api/mood/log` | `PlayController@mood` | Logged-in player |
| POST | `/api/prefs/save` | `AccountController@preferences` | Logged-in player |
| POST | `/api/profile/save` | `AccountController@profile` | Logged-in player |
| POST | `/api/progress/clear` | `AccountController@clear` | Logged-in player |
| POST | `/api/progress/reset` | `AccountController@reset` | Logged-in player |
| POST | `/api/quest/claim` | `PlayController@claim` | Logged-in player |
| GET | `/api/saves/load` | `PlayController@loadSaves` | Logged-in player |
| POST | `/api/saves/store` | `PlayController@storeSave` | Logged-in player |
| GET | `/api/state` | `AccountController@state` | Logged-in player |
| POST | `/api/vault/collect` | `PlayController@collect` | Logged-in player |

### Admin side (51)

| Method | Address | Program part | Who |
|---|---|---|---|
| GET | `/admin` | Leads to the dashboard | Everyone |
| GET | `/admin/activity-log` | `ActivityLogController` | Administrator; the Super Admin sees all |
| GET | `/admin/admins` | `AdminController@index` | Super Admin |
| POST | `/admin/admins` | `AdminController@store` | Super Admin |
| GET | `/admin/admins/create` | `AdminController@create` | Super Admin |
| GET | `/admin/admins/{admin}` | `AdminController@show` | Super Admin |
| PUT, PATCH | `/admin/admins/{admin}` | `AdminController@update` | Super Admin |
| PATCH | `/admin/admins/{admin}/block` | `AdminController@block` | Super Admin |
| GET | `/admin/admins/{admin}/edit` | `AdminController@edit` | Super Admin |
| GET | `/admin/admins/{admin}/password` | `PasswordController@editFor` | Super Admin |
| PUT | `/admin/admins/{admin}/password` | `PasswordController@updateFor` | Super Admin |
| PATCH | `/admin/admins/{admin}/unblock` | `AdminController@unblock` | Super Admin |
| GET | `/admin/articles` | `ArticleController@index` | Administrator; `ArticlePolicy` decides |
| POST | `/admin/articles` | `ArticleController@store` | Administrator; `ArticlePolicy` decides |
| GET | `/admin/articles/bin` | `ArticleController@bin` | Administrator; `ArticlePolicy` decides |
| GET | `/admin/articles/create` | `ArticleController@create` | Administrator; `ArticlePolicy` decides |
| GET | `/admin/articles/pdf` | `ArticlePdfController@index` | Administrator; `ArticlePolicy` decides |
| POST, PUT | `/admin/articles/preview` | `ArticleController@preview` | Administrator; `ArticlePolicy` decides |
| GET | `/admin/articles/{article}` | `ArticleController@show` | Administrator; `ArticlePolicy` decides |
| PUT, PATCH | `/admin/articles/{article}` | `ArticleController@update` | Administrator; `ArticlePolicy` decides |
| DELETE | `/admin/articles/{article}` | `ArticleController@destroy` | Administrator; `ArticlePolicy` decides |
| GET | `/admin/articles/{article}/edit` | `ArticleController@edit` | Administrator; `ArticlePolicy` decides |
| GET | `/admin/articles/{article}/image` | `ArticleController@image` | Administrator; `ArticlePolicy` decides |
| GET | `/admin/articles/{article}/pdf` | `ArticlePdfController@show` | Administrator; `ArticlePolicy` decides |
| PATCH | `/admin/articles/{article}/restore` | `ArticleController@restore` | Administrator; `ArticlePolicy` decides |
| POST | `/admin/articles/{article}/submit` | `ArticleController@submit` | Administrator; `ArticlePolicy` decides |
| PATCH | `/admin/articles/{article}/unpublish` | `ArticleController@unpublish` | Administrator; `ArticlePolicy` decides |
| GET | `/admin/categories` | `CategoryController@index` | Super Admin, Admin |
| POST | `/admin/categories` | `CategoryController@store` | Super Admin, Admin |
| GET | `/admin/categories/create` | `CategoryController@create` | Super Admin, Admin |
| GET | `/admin/categories/{category}` | `CategoryController@show` | Super Admin, Admin |
| PUT, PATCH | `/admin/categories/{category}` | `CategoryController@update` | Super Admin, Admin |
| DELETE | `/admin/categories/{category}` | `CategoryController@destroy` | Super Admin, Admin |
| GET | `/admin/categories/{category}/edit` | `CategoryController@edit` | Super Admin, Admin |
| GET | `/admin/dashboard` | `DashboardController` | Every administrator |
| GET | `/admin/login` | `LoginController@create` | Not logged in |
| POST | `/admin/login` | `LoginController@store` | Not logged in |
| POST | `/admin/logout` | `LoginController@destroy` | Every administrator |
| GET | `/admin/notifications` | `NotificationController@index` | Administrator; own ones |
| PATCH | `/admin/notifications/read` | `NotificationController@readAll` | Administrator; own ones |
| PATCH | `/admin/notifications/{notification}/open` | `NotificationController@open` | Administrator; own ones |
| PATCH | `/admin/notifications/{notification}/read` | `NotificationController@read` | Administrator; own ones |
| GET | `/admin/password` | `PasswordController@edit` | Every administrator |
| PUT | `/admin/password` | `PasswordController@update` | Every administrator |
| GET | `/admin/reports` | `ReportController@index` | Administrator; sees only what the role may read |
| GET | `/admin/reports/pdf` | `ReportController@pdf` | Administrator; sees only what the role may read |
| GET | `/admin/reviews` | `ReviewController@index` | Super Admin |
| GET | `/admin/reviews/{article}` | `ReviewController@show` | Super Admin |
| POST | `/admin/reviews/{article}/approve` | `ReviewController@approve` | Super Admin |
| POST | `/admin/reviews/{article}/return` | `ReviewController@sendBack` | Super Admin |
| GET | `/admin/submissions` | `SubmissionController` | Super Admin, Admin |

### Laravel (1)

| Method | Address | Program part | Who |
|---|---|---|---|
| GET | `/up` | Shows whether Laravel runs | Everyone |
