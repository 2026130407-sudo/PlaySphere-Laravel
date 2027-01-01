# Administrator Manual

**Address on this computer:** http://127.0.0.1:8001/admin, or on the website: menu (☰) > **Admin Login**. The pictures show made-up sample data.

## 1. For everyone

- **Log in** with email and password. There is no registration: a Super Admin creates accounts. You are logged out after 60 minutes without use or when you close the browser, unless you chose **Keep me logged in on this computer**. After five wrong passwords you have to wait 15 minutes.
- **Back to the website:** the button **Back to PlaySphere** at the top. You stay logged in. On the login page it is **Back to Main Website**.
- **Light or dark:** the sun or moon at the top. The main website changes too, and the other way round.
- **Menu:** Dashboard, Articles, Game Management, Users, Activity Log & Reports, Administrators. You see only what your role may open. Articles, Game Management and Activity Log & Reports have tabs below the title. On a phone the menu opens with ☰.
- **Notifications:** the bell at the top right. **Open article** marks a message as read.
- **Change your password:** at the bottom of the menu. Your other devices are logged out.
- **PDF:** **Export list to PDF** in Articles, **Export to PDF** on an article, **Export report to PDF** in Activity Log & Reports > Reports. A PDF contains everything your filters show, from all pages.

![Login](screenshots/20-admin-login.png)
![The dashboard in the dark theme](screenshots/52-dashboard-dark.png)

## 2. Admin

![Dashboard of an Admin](screenshots/30-dashboard-admin.png)

**Write an article**

1. Articles > **New article**.
2. Enter title, introduction, content and category. Leave an empty line between parts. Start a line with `## ` for a heading, `- ` for a list item or `! ` for a tip.
3. Add at least one source with a title and a complete link.
4. Optional: choose a **featured picture** (JPG, PNG or WebP, at least 640 × 360 pixels, at most 4 MB). Without one, the PlaySphere artwork is shown.
5. Choose **Save as draft**, **Preview**, or **Save and submit for review**.

![Article form](screenshots/23-article-form.png)

**Correct a returned article:** Articles > **My Submissions** > open it and read the comment > **Edit** > **Save and submit again**.

![My submissions](screenshots/31-my-submissions.png)

**Delete or restore a draft:** open it > **Move to bin** > confirm. To restore: Articles > **Bin** > **Restore**.

**Categories:** Articles > **Categories** > **New category**, or edit and delete one. A category that has articles cannot be deleted.

**Add a game:** Game Management > **Add new game** > choose the ZIP file and fill in the form > **Save game** > **Preview game**. A Super Admin publishes it. Everything about it: [Game Management Guide](GAME_MANAGEMENT_GUIDE.md).

**Look up a player:** Users > type a name or an email, or choose a status and an order > **Search** > **View details**. You see XP, points, level, games, achievements and the reward history. Nothing can be changed there.

![Users](screenshots/50-users.png)
![Details of a player](screenshots/51-user-details.png)

## 3. Super Admin

![Dashboard of a Super Admin](screenshots/21-dashboard-super-admin.png)

**Review an article**

1. Open Articles > **Review Queue**. The number beside it shows how many articles wait. The article that has waited longest is first.
2. Choose **Review article**. Read the text, open the sources, check earlier comments.
3. Choose **Approve and publish**: the article appears on the player side at once. Or write a comment and choose **Return for revision**.

![Review queue](screenshots/24-review-queue.png)
![Review page](screenshots/25-review.png)

**Published article:** open it to edit it, move it back to draft or move it to the bin. Players no longer see it after the last two, and its author gets a notification when it goes back to draft.

**Reports:** Activity Log & Reports > **Reports** > choose a report > set dates, status, category or author > **Filter** > **Export report to PDF**.

![Reports](screenshots/26-reports.png)

**Games:** Game Management > open a game > **Preview game** > **Publish game**. There you also unpublish, archive, change rewards and go back to an earlier version.

![Game Management](screenshots/40-game-management.png)

**Players:** as for an Admin. You also see how often a player chose each mood. This is personal, so look only when there is a reason.

**Accounts:** Administrators > **New account**. Give the first password to its owner privately. You can edit an account, reset its password (your own password is needed) or block it. After a reset, the person is logged out everywhere. A blocked person is logged out at once. You cannot block yourself.

![Administrators](screenshots/27-administrators.png)

**Activity log:** Activity Log & Reports > **Activity Log** > filter by action, administrator or date. Entries cannot be changed.

![Activity log](screenshots/28-activity-log.png)

**First Super Admin:** only on the computer itself, with `php artisan admin:create-super`.

## 4. Moderator

See the [Moderator Manual](MODERATOR_USER_MANUAL.md).

## 5. If something does not work

| Message or problem | What to do |
|---|---|
| "The article still needs at least one source" | Edit the article and add a source |
| "This article is not waiting for review" | Someone has already reviewed it |
| "This article was submitted again in the meantime" | Open it from the review queue and read the new version |
| 403 page | Your role may not open this page |
| 419 page | The page was open too long. Go back, reload and try again |
| "Too many failed attempts" | Wait 15 minutes |
| Forgotten password | Ask a Super Admin to reset it. If the only Super Admin forgot it: create another one on the computer itself with `php artisan admin:create-super` |
