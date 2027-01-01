# Project Report

**Draft for the IMS566 group report.** The same text, together with the manuals, is in the Word file `docs/report/PlaySphere-IMS566-Report-Draft.docx`. Complete the places marked **[GROUP: …]**, read everything together, then save it as one PDF.

## 1. Introduction

### 1.1 Background

PlaySphere is a digital wellness platform with the motto "Relax. Play. Recharge." Its purpose is stress relief through short browser games. Daily challenges, achievements and rewards motivate, a mood check-in and articles about stress, sleep and healthy digital habits add the wellness side. For IMS566, the website and its administration were brought together in one information management system built with Laravel and MySQL.

### 1.2 Problem

- Students and working people need short breaks, but many websites for breaks have no healthy limit and no reliable information.
- The first version of PlaySphere had no administration for its games and articles. They stood in program files, so nobody could add, check or withdraw one without changing code.
- Without an approval step, wrong or unsupported health information could reach readers.

### 1.3 Objectives

1. Provide one system for players and administrators with one database.
2. Manage games and wellness articles completely: create, read, update, delete, search and export.
3. Publish an article only after a Super Admin has approved it.
4. Give each administrator only the rights that the role needs.
5. Let the server, not the browser, decide about XP and points.
6. Work on small and large screens.

### 1.4 Scope

| Included | Not included |
|---|---|
| Player side with 24 games, accounts, rewards, community and articles | Changing the XP or points of a player by hand |
| Admin side with three roles: Game Management, article approval, a read-only list of players, reports and PDF | Hiding posts or blocking players on the admin side |
| Use on one computer with Laragon | A public website |

### 1.5 Users

| User | Aim |
|---|---|
| Guest | Try games and read articles without an account |
| Player | Keep progress, earn rewards, take part in the community |
| Admin | Write articles and submit them, prepare games, look up players |
| Super Admin | Review articles, publish games, manage administrators, see all reports |
| Moderator | Read submissions and reports |

## 2. GitHub repository

Address: https://github.com/2026130407-sudo/PlaySphere-Laravel

The repository is public. It contains the code and the documents, but no passwords, no backups and no data of players.

## 3. Database design

One MySQL 8 database, `playsphere_laravel`, serves both sides: 36 tables with 45 foreign keys. Tables with personal data of players are separate from those of administrators, so an administrator is never a player by accident. Important rules are in the database itself: a category that is in use cannot be deleted, and the same reward cannot be booked twice.

![ERD: all 36 tables in ten modules](database/erd/playsphere_erd_master_overview.png)

The complete ERD with one diagram for each module is in `docs/database/erd/playsphere_erd_complete.pdf`. The next three pictures show the main parts.

![ERD: games and rewards](evidence/E41-erd-games-and-rewards.png)
![ERD: account, wellness and community](evidence/E42-erd-account-and-community.png)
![ERD: administrators and articles](evidence/E43-erd-admin-side.png)

| Main table | Content |
|---|---|
| `users`, `user_profiles`, `user_progress` | Players, their profile, XP and points |
| `games`, `game_plays`, `game_completions` | Games, opened games, results |
| `game_categories`, `game_versions`, `game_providers` | Game Management: categories, uploaded ZIP files, approved websites |
| `reward_transactions` | Ledger: every XP and point ever given or spent |
| `community_posts`, `community_comments`, `community_likes` | Community |
| `admins`, `admin_roles` | Administrators and their three roles |
| `articles`, `article_categories`, `article_sources` | Articles with category and sources |
| `article_submission_histories` | Every step of the approval |
| `admin_notifications`, `admin_activity_logs` | Messages and log |

All columns are in the data dictionary, `docs/DATA_DICTIONARY.md`.

## 4. System requirements

### 4.1 Software

| Part | Used |
|---|---|
| Server language and framework | PHP 8.3, Laravel 13 |
| Database | MySQL 8 |
| Admin pages | Bootstrap 5.3 |
| Player pages | HTML, CSS and JavaScript of the original website in Blade templates |
| PDF | laravel-dompdf |
| Development computer | Windows 11 with Laragon |

### 4.2 Architecture

![Architecture](evidence/E44-architecture.png)

The browser sends a request to Laravel. A route leads it through checks (login, role, limits) to a controller. A service applies the rules and saves the data. The answer is a page, data for a page, or a PDF.

### 4.3 Main functional requirements

| Player side | Admin side |
|---|---|
| Register, log in, change and reset the password | Log in; accounts are created by a Super Admin |
| Play 24 games and keep the progress | Create, read, update, delete and restore articles |
| Earn XP and points decided by the server | Submit, review, return and approve articles |
| Daily challenges, achievements, badges | Categories |
| Choose one of 40 characters | Search and filter |
| Mood check-in and history | Reports and PDF export |
| Posts, comments, likes, leaderboard | Notifications and activity log |
| Play games that administrators added | Upload, check, preview and publish games |

## 5. User interface

The player side keeps the design of the original website: a dark theme with purple, blue and cyan, and Soft Lavender as light theme. The menu is the same on every page and folds together on small screens. The admin side uses Bootstrap with the same colours, letters and both themes: the menu on the left, the content on the right, and one clear main button on each page. The light or dark setting is shared, so a change on one side also changes the other.

![Home page](screenshots/01-home.png)
![Light theme](screenshots/14-light-theme.png)
![Dashboard of the Super Admin](screenshots/21-dashboard-super-admin.png)

The pages were checked in Chrome at 14 screen sizes from 320 × 568 to 1920 × 1080 pixels, in both themes. Real phones and tablets are not tested yet.

![Home page, 414 pixels wide](evidence/E13-phone-414-home.png)

## 6. Workflow of an article

An article moves through these states:

| From | Action | Who | To |
|---|---|---|---|
| (new) | Save | Admin, Super Admin | Draft |
| Draft | Submit for review | Author, Super Admin | Pending |
| Pending | Approve and publish | Super Admin | Published |
| Pending | Return with a comment | Super Admin | Returned |
| Returned | Correct and submit again | Author, Super Admin | Pending |
| Published | Move to draft | Super Admin | Draft |

### 6.1 Create

The form asks for title, introduction, content, category, at least one source for the submission, and an optional picture. Laravel checks every field and shows a message next to a wrong one.

![Article form](evidence/E22-article-form.png)

### 6.2 Read

The list can be searched and filtered. A click on a title shows the article with its sources and history.

![Detail page of a draft](evidence/E23-article-created-draft.png)

### 6.3 Update and delete

Authors change their own drafts. Deleting asks first and moves the article into a bin, from which it can be restored.

![Question before deleting](evidence/E25-delete-question.png)

### 6.4 Submit, return and approve

While an article is pending, nobody can change it. The Super Admin gets a notification, reads the article and decides. Every step is kept with person, time and comment.

![Review page](evidence/E31-review-page.png)
![Returned with a comment](evidence/E32-returned-with-comment.png)
![Approved and published](evidence/E33-approved-and-published.png)
![The article on the player side](evidence/E34-article-on-the-player-side.png)

### 6.5 Reports and PDF

Four reports can be filtered by date, status, category and author. The PDF contains the same filtered data.

![Reports](evidence/E35-reports.png)
![PDF of a report](evidence/E45-pdf-report.png)

## 7. Security and testing

- Passwords are stored as bcrypt hashes. After five wrong logins a person has to wait 15 minutes.
- Roles are checked on the server for every request. A forbidden page answers 403.
- Uploaded games are not trusted: the ZIP file is checked, the game runs in a closed frame and gives no rewards.
- A game only reports a result. The server checks it and books each reward once.
- 460 automatic tests with 4,928 checks passed on 2 January 2027. All 23 games with rewards were also played to a win by scripts.
- Not tested: real phones, other browsers than Chrome, a public server, and a complete login with a real Google account. Emails to a real mailbox need a mail account.

Details: `docs/SECURITY_REPORT.md`, `docs/TESTING_REPORT.md`, `docs/PROJECT_LIMITATIONS.md`.

## 8. Team: roles and contributions

[GROUP: complete the table. Only write what each person really did. Do this in the Word file: this file is in a public repository, so names and student numbers do not belong here.]

| Name | Student number | Role | Contribution |
|---|---|---|---|
| | | | |
| | | | |
| | | | |
| | | | |

[GROUP: say which parts existed before the project, and declare the use of AI tools as your lecturer requires.]

## 9. Contact

[GROUP: names and university email addresses, if the group agrees to print them.]

## 10. Conclusion and reflection

### 10.1 Conclusion

The project turned a website and a separate admin system into one Laravel application. Wellness articles now go through a real process with clear roles, and nothing is published without approval. Players keep their games, design and progress, while the server decides about every reward. The system meets the requirements of the brief on a local computer. Before public use it needs a mail account, a decision about the contact form, a check of all rights and a professional security test.

### 10.2 Next steps

- Administrators can hide posts and block players.
- Players can delete their account and download their data.
- Contact messages are stored and answered on the admin side.
- Games load all their parts from the own server.

### 10.3 Reflection

[GROUP: write this part yourselves. These questions can help:]

- What was the most difficult part, and how did you solve it?
- What would you do differently next time?
- What did each member learn about Laravel, databases and teamwork?
- How did you check work that a tool or an AI produced?

## 11. References

- Laravel documentation 13.x, https://laravel.com/docs/13.x
- MySQL 8.4 Reference Manual, https://dev.mysql.com/doc/refman/8.4/en/
- OWASP Cheat Sheet Series, https://cheatsheetseries.owasp.org
- Bootstrap 5.3 documentation, https://getbootstrap.com/docs/5.3/
- W3C, Web Content Accessibility Guidelines 2.2, https://www.w3.org/TR/WCAG22/

The covers of the 24 games were made for this project with AI assistance; ten contain free 3D models by Kenney (CC0) or map data by Natural Earth (public domain). Every source and licence: `docs/ARTWORK_ATTRIBUTION.md`.

All sources with their findings: `docs/RESEARCH_REFERENCES.md`. The sources of the wellness articles are shown below each article.
