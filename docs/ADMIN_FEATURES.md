# Admin Side: Features

How to use them is in the [Administrator Manual](ADMIN_USER_MANUAL.md) and the [Moderator Manual](MODERATOR_USER_MANUAL.md).

## Menu

| Entry | Tabs | Who |
|---|---|---|
| Dashboard | | All |
| Articles | All Articles, My Submissions, Review Queue, Categories | All; each tab only for those who may open it |
| Game Management | Overview, All games, Add new game, Categories, Uploads and versions, Approved websites, Game activity | All; some tabs only for some roles |
| Users | | Super Admin, Admin |
| Activity Log & Reports | Activity Log, Reports | All |
| Administrators | | Super Admin |

The menu and the tabs are written down once, in `app/View/AdminLayout.php`; the tabs of Game Management are in `resources/views/admin/games/tabs.blade.php`. On tablets and phones the menu opens with the button at the top left.

**Back to PlaySphere** at the top of every page opens the main website; the administrator stays logged in. The login page has **Back to Main Website**, also after logging out.

## Functions

| Function | Address | Who | Main files |
|---|---|---|---|
| Login, logout | `/admin/login` | Administrators | `LoginController`, `LoginRequest` |
| Dashboard | `/admin/dashboard` | All; content depends on the role | `DashboardController` |
| Articles: list, search, filter, detail | `/admin/articles` | All; see the role matrix | `ArticleController`, `ArticleFilters` |
| Articles: create, edit, preview, picture | `/admin/articles/create` | Super Admin, Admin | `ArticleRequest`, `ArticleImages` |
| Bin: delete and restore | `/admin/articles/bin` | Super Admin, Admin (own drafts) | `ArticleController` |
| Categories | `/admin/categories` | Super Admin, Admin | `CategoryController` |
| Submit | Button on an article | Author, Super Admin | `ArticleWorkflow` |
| My submissions | `/admin/submissions` | Super Admin, Admin | `SubmissionController` |
| Review queue: approve, return | `/admin/reviews` | Super Admin | `ReviewController`, `ArticleWorkflow` |
| Notifications | `/admin/notifications` | All, own ones | `NotificationController` |
| Reports | `/admin/reports` | All; numbers depend on the role | `ReportController`, `ArticleReports` |
| PDF | Buttons in Articles, an article and Reports | All, what they may read | `ArticlePdfController`, `PdfFile` |
| Game Management | `/admin/games` | All read; Super Admin and Admin prepare; Super Admin publishes | `Admin/Game*Controller`, `app/Services/Games`, see [guide](GAME_MANAGEMENT_GUIDE.md) |
| Users: list and details, read-only | `/admin/users` | Super Admin, Admin | `UserController`, `app/Services/Users` |
| Administrators | `/admin/admins` | Super Admin | `AdminController`, `AdminAccounts` |
| Activity log | `/admin/activity-log` | Super Admin all, others their own | `ActivityLogController`, `ActivityLogger` |

## Dashboard

Shows the number of articles by status, what waits for the person, the newest activity, and charts: submissions in each of the last six months, and for the Super Admin the active players on each of the last 14 days. Every role sees the number of games. Super Admins and Admins also see the number of registered players, the newest registrations and a summary of what all players did. With no data, it says so instead of showing an empty chart.

## Users

A list of everybody who registered on the website, with name, email, role, XP, points, level, finished games, account status and date of registration.

- **Search** by name or email, **filter** by role and account status, **order** by registration, XP, points or name, 15 per page.
- The **role** is always Player: administrators are kept in another table and are listed under Administrators.
- **Details** of a player: last login, character, XP and points with what was earned and spent in total, finished games, today's challenges, achievements, and the complete reward history. The page compares the balance with the history and says so if they differ.
- **Mood check-ins** are personal. Only a Super Admin sees how often each mood was chosen.
- **Read-only:** there is no address that changes a player, XP or points. Passwords, full names, dates of birth and technical identifiers are never shown.

## Light and dark

Both sides share one setting. The sun and moon button on either side changes it for both, also in other open tabs, and it stays after a login or logout. The browser keeps it under the key `ps_theme`; a logged-in player also has it in the account (`user_profiles.preferences`). The script is `public/js/theme.js`, the colours are in `public/css/tokens.css`, which both sides use. System Default, chosen in the settings of a player, works on the admin side too.

## Search and filters

Articles: words in title or introduction, status, category, author. Reports: kind of report, dates, status, category, author. The filters stay in the address, so a filtered list can be opened again, and the PDF contains exactly the filtered articles from all pages.

## Reports

| Report | Contains |
|---|---|
| Article Summary Report | Number of articles in each status |
| Category Report | Articles for each category |
| Submission Report | What was submitted and when |
| Review Activity Report | Approvals and returns with the reviewer |

An Admin gets only their own articles, a Moderator everything except drafts.

## Pictures

JPG, PNG or WebP, at least 640 × 360 pixels, at most 4 MB. The server draws the picture again as WebP, which removes hidden data, gives it a random name and keeps it in a private folder.

## Notifications

| Event | Who gets one |
|---|---|
| Article submitted | Author, the person who submitted, all active Super Admins |
| Returned, approved, moved back to draft | Author |

The process itself is in [ARTICLE_WORKFLOW.md](ARTICLE_WORKFLOW.md).
