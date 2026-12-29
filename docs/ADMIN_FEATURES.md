# Admin Side: Features

How to use them is in the [Administrator Manual](ADMIN_USER_MANUAL.md) and the [Moderator Manual](MODERATOR_USER_MANUAL.md).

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
| Administrators | `/admin/admins` | Super Admin | `AdminController`, `AdminAccounts` |
| Activity log | `/admin/activity-log` | Super Admin all, others their own | `ActivityLogController`, `ActivityLogger` |

## Dashboard

Shows the number of articles by status, what waits for the person, the newest activity, and charts: submissions in each of the last six months, and for the Super Admin the active players on each of the last 14 days. Only the Super Admin sees how many players there are. With no data, it says so instead of showing an empty chart.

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
