# Testing Evidence Index

All pictures and lists were made on 29 December 2026 in a new, empty test installation with a temporary MySQL server. **All persons are made up:** the player MintFox and three sample administrators. Folder: `docs/evidence`.

## Player side

| No. | Shows | Requirement |
|---|---|---|
| [E01](evidence/E01-register-form.png), [E02](evidence/E02-new-profile-zero.png) | Registration; a new profile starts at zero | P1, P4 |
| [E03](evidence/E03-login-form.png) | Login | P1 |
| [E04](evidence/E04-game-won.png) | Liquid Sort won: +150 XP, +75 points | P5, P6 |
| [E05](evidence/E05-profile-after-the-game.png) | Profile after this win | P4 |
| [E06](evidence/E06-mood-check-in.png) | Mood check-in, +50 XP | P15 |
| [E07](evidence/E07-avatar-saved.png) | Avatar chosen and saved | P11 |
| [E08](evidence/E08-community-post.png) | Community post, +30 XP | P14 |
| [E09](evidence/E09-daily-challenges-open.png), [E10](evidence/E10-daily-challenges-claimed.png) | Daily challenges before and after | P7 |
| [E11](evidence/E11-leaderboard.png) | Leaderboard; demo profiles separate | P13 |
| [E12](evidence/E12-achievements.png) | Achievements | P8 |
| [E13](evidence/E13-phone-414-home.png), [E14](evidence/E14-phone-414-profile.png), [E15](evidence/E15-tablet-768-games.png) | 414 and 768 pixels wide (window sizes, not devices) | Q2 |
| [E48](evidence/E48-reset-email-in-local-test-mailbox.png) | Reset email in a test mailbox on this computer | P3 |
| [E49](evidence/E49-games-won.png) | 18 games at the moment of the win. The names beginning with "Bot" are test accounts; the times are UTC | P5 |

## Admin side

| No. | Shows | Requirement |
|---|---|---|
| [E20](evidence/E20-admin-login.png), [E21](evidence/E21-dashboard-admin.png) | Login; dashboard of an Admin without articles | M1, M11 |
| [E22](evidence/E22-article-form.png), [E23](evidence/E23-article-created-draft.png), [E24](evidence/E24-article-updated.png) | Create, detail, update | M4 |
| [E25](evidence/E25-delete-question.png), [E26](evidence/E26-bin.png) | Delete with a question, bin | M4 |
| [E27](evidence/E27-article-submitted.png) | Submitted, cannot be changed | M7 |
| [E28](evidence/E28-dashboard-super-admin.png), [E29](evidence/E29-notification.png) | Dashboard and notification of the Super Admin | M9, M11 |
| [E30](evidence/E30-review-queue.png), [E31](evidence/E31-review-page.png), [E32](evidence/E32-returned-with-comment.png) | Review queue, review, returned with a comment | M7 |
| [E33](evidence/E33-approved-and-published.png), [E34](evidence/E34-article-on-the-player-side.png) | Approved; visible to players | M7, P17 |
| [E35](evidence/E35-reports.png), [E45](evidence/E45-pdf-report.png), [E46](evidence/E46-pdf-article-list.png), [E47](evidence/E47-pdf-article.png) | Reports and three PDFs | M12 |
| [E36](evidence/E36-administrators.png), [E37](evidence/E37-activity-log.png) | Administrators, activity log | M3, M9 |
| [E38](evidence/E38-dashboard-moderator.png), [E39](evidence/E39-role-restriction-403.png) | Moderator: dashboard; forbidden page | M2 |
| [E40](evidence/E40-phone-414-admin-articles.png) | Admin side 414 pixels wide | Q2 |

## Database and lists

| No. | Shows | Requirement |
|---|---|---|
| [E41](evidence/E41-erd-games-and-rewards.png), [E42](evidence/E42-erd-account-and-community.png), [E43](evidence/E43-erd-admin-side.png) | ERD as pictures | A5 |
| [E44](evidence/E44-architecture.png) | Architecture | A1 |
| [T01](evidence/T01-database.txt) | Tables, rights of the MySQL user, migrations | A4, A5 |
| [T02](evidence/T02-setup-script.txt) | Setup script: check, complete run, refused second run | A4 |
| [T03](evidence/T03-reward-ledger.txt) | Ledger of MintFox: 690 XP and 75 points | P6 |
| [T04](evidence/T04-automatic-tests.txt) | Every automatic test with its result | all |
| [T05](evidence/T05-final-system-test.txt) | Final test: 526 checks by direct requests, player and admin side | all |

More pictures of all pages, for the manuals: `docs/screenshots`.

## Not in pictures

Tests of links, 486 page views at six widths, keyboard and two tabs were made by scripts and gave only text. Their results are in [TESTING_REPORT.md](TESTING_REPORT.md). No picture exists for tests that nobody carried out.
