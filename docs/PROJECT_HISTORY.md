# Project History

The dates come from the Git history of the two earlier projects and from the files of this one.

| Date | Step |
|---|---|
| 28 December 2026, 00:58 | First saved version of the PlaySphere website: pages and games, progress kept in the browser |
| 28 December, 01:05 to 01:58 | Audit repairs: safe saving, honest game rewards, links, readability; unverified contact details removed |
| 28 December, 02:36 to 03:10 | Accounts, MySQL database, rewards decided by the server, saved games, real leaderboard |
| 28 December, 16:15 to 17:46 | Labelled demo profiles, Play & Learn, nine wellness articles, Soft Lavender light theme, repository prepared for GitHub |
| 28 December, 22:52 | PlaySphere Admin: article submission and approval system in Laravel 13 |
| 28 and 29 December | This project: both sides in one Laravel application |

## What happened in this project

1. Both ZIP files were unpacked into a temporary folder and compared with the project prompt. Backups were made.
2. The admin project became the base and moved to `/admin`, with its own login.
3. The player database was designed again as Laravel migrations, and the plain PHP server code was rewritten as Laravel services with the same answers.
4. The player pages became Blade views. Design, scripts, games and artwork stayed.
5. Added: editing posts, password reset, "Member since", pictures for articles, dashboard charts, import of the old accounts.
6. Tested with automatic tests and in the browser, then documented.
7. Checked a second time from the beginning, without trusting the first report. Safety faults and other faults were repaired, among them the ranking with demo profiles and the email that could reveal an account. See [TESTING_REPORT.md](TESTING_REPORT.md), part 6.
8. The setup got a check mode that changes nothing.
9. Documents compared with the program, evidence collected, report draft written.
10. Git repository made on this computer.
11. After the owner's approval on 29 December 2026: new backup of the old database, checked and compared; setup in the owner's MySQL; first Super Admin created by the owner.
12. Final test of the whole running application on 29 December 2026: 526 checks by direct requests, games, six widths, documents. Small faults repaired, see [TESTING_REPORT.md](TESTING_REPORT.md), part 6.
13. After the final test, uploaded to a new private GitHub repository of the owner, with the owner's approval.
14. The symbols on the game cards were replaced by 24 covers made for this project, see [ARTWORK_ATTRIBUTION.md](ARTWORK_ATTRIBUTION.md). Games, names and rewards were not changed.
15. The menu of the player side got the entry **Admin Login**. It only leads to `/admin`; login and roles were not changed.
16. Login of players with Google, Facebook and Apple was added, with a new table and a safe way to connect existing accounts. It is switched off until the owner enters the settings of the providers, see [SOCIAL_LOGIN_SETUP_GUIDE.md](SOCIAL_LOGIN_SETUP_GUIDE.md). The admin side was not changed.
17. Game Management was added to the admin side: the 24 games were connected, and administrators can upload HTML5 games as ZIP files, preview and publish them, see [GAME_MANAGEMENT_GUIDE.md](GAME_MANAGEMENT_GUIDE.md). Game files, rewards and history of the players were not changed.
18. The database was grouped by function and the history of the players protected, see [DATABASE_DESIGN.md](DATABASE_DESIGN.md).
19. On 1 January 2027 the admin side got the look of the main website, a light or dark setting shared by both sides, a shorter menu with tabs, the way back to the main website, and the read-only section Users, see [ADMIN_FEATURES.md](ADMIN_FEATURES.md). The database was not changed.
20. On 1 January 2027 the login and registration pages were arranged again: first the normal form, below it "Or" and the button for Google. Wrong settings and missing connections got clear messages, and `php artisan google:check` tests the settings. Three photos of the project owner were added to articles. The database was not changed.
21. On 2 January 2027, 14 games were improved ([Phase 2](PHASE_2_GAME_IMPROVEMENT_REPORT.md)), the pages were made comfortable for phones and tablets ([Phase 3](PHASE_3_RESPONSIVE_AND_FINAL_POLISH_REPORT.md)), and the whole project was checked for the submission ([Phase 4](PHASE_4_FINAL_PROJECT_VERIFICATION_REPORT.md)). The repository is public since 29 December 2026.
