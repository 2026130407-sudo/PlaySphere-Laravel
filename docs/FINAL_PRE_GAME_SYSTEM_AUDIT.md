# Final System Audit Before the Game Phase

**Date:** 1 January 2027. **Audited version:** commit `c44a0f7` on `main`.

This is a self-check made with AI assistance, not a professional security test and not a certificate.

**Status words:** PASS · FAIL · PARTIAL · MANUAL TEST REQUIRED · NOT TESTED

## 1. Executive summary

PlaySphere is stable. All 460 automatic tests passed, no page ended in a server error, and the real database is complete and consistent.

- **One layout fault** was found and repaired (section 14).
- **One fault in a game**, Block Blast, was found and proven. It was repaired after the audit, with the approval of the project owner (section 14).
- **The login with a real Google account** has not been completed by anybody yet.
- **Emails are not sent**, and the contact form is only a demonstration. Both pages say so.
- **19 of 24 games** were played to a real win. Four have no confirmed win in this audit, and Snaker.io has none by design.

**Ready for the game phase:** yes, see section 17.

## 2. Project environment

| Part | Value |
|---|---|
| Computer | Windows 11, Laragon |
| PHP / Laravel | 8.3.33 / 13.49.0 |
| Database | MySQL 8.4.3, `playsphere_laravel` |
| Browser for tests | Google Chrome 159, without a visible window |
| Settings | `APP_ENV=local`, `APP_DEBUG=false`, no settings cache, 20 of 20 migrations run |

**How it was tested.** Everything that writes data ran in a copy of the project with its own MySQL server and made-up accounts. The real website was only opened as a visitor. Copy and test server were removed afterwards.

**Backup made before the audit**, in `D:\laragon\www\PlaySphere-Backups`:

- `playsphere_laravel_before_audit_20270101-182341.sql`, restored as a test: identical in structure and contents
- `playsphere-laravel-files_20270101-182341.zip`, all files without `vendor`, `node_modules` and `.git`
- `playsphere-laravel-git_20270101-182341.bundle`, the whole Git history

The ZIP file contains `.env`. Keep it private.

## 3. Modules tested

| Module | Status | Note |
|---|---|---|
| Registration, login, logout | PASS | |
| Google login | MANUAL TEST REQUIRED | Everything up to the page of Google passed |
| Forgotten password | PARTIAL | The whole path works, but no email leaves the computer |
| Profile, settings | PASS | |
| Avatar Studio | PASS | |
| XP, points, levels, history | PASS | |
| Achievements, Rewards Vault, Daily Challenges | PASS | |
| Mood Tracker | PASS | |
| Community, Leaderboard | PASS | |
| Wellness Articles, Play & Learn | PASS | The 18 videos themselves were not watched |
| Contact Us | PARTIAL | Demonstration: nothing is stored or sent |
| Dark and light theme, shared with the admin side | PASS | |
| Admin side, all sections | PASS | |
| Roles and permissions | PASS | |
| Database | PASS | |
| 24 games | PARTIAL | See section 8 |
| Six screen sizes | PASS | Browser windows, not real phones |

### What the numbers mean

| Test | Count | Result |
|---|---|---|
| Automatic tests (PHPUnit) | 460 tests with 4,928 single checks: 294 tests of the admin side, 166 of the player side | All passed |
| Requests: admin side, article workflow, PDF, pages | 44 checks | All passed |
| Requests: the path of a new player | 30 checks | All passed |
| Requests: permissions and attacks | 72 checks | All passed |
| Chrome: player pages operated | 25 + 17 + 7 checks (2 of them made twice) | All passed |
| Chrome: admin side operated | 25 checks | All passed |
| Chrome: shared theme | 39 checks | All passed |
| Chrome: pages at six sizes | 552 views | No remark left |
| Chrome: games at six sizes | 144 views | No remark left |

The automatic tests overlap with the others, so the numbers must not be added up. Some checks failed at first because of mistakes in the test scripts. They were corrected and repeated.

## 4. Google Sign-In

| No. | Check | Status |
|---|---|---|
| 1 | Client ID is filled in | PASS |
| 2 | Client secret is filled in (value not shown) | PASS |
| 3 | Callback is `http://127.0.0.1:8001/auth/google/callback` | PASS |
| 4 | `php artisan google:check`: Google accepts ID, callback and secret | PASS |
| 5 | No outdated settings cache | PASS |
| 6, 7 | One button on the login page and one on the registration page | PASS |
| 8 | Button works in dark and light theme | PASS |
| 9 | Opens the real page of Google (4 times: 2 pages × 2 themes) | PASS |
| 10 | State and PKCE; a false, missing or used state is refused | PASS |
| 11 | Cancelled, denied, expired and invalid answers give a clear message | PASS |
| 12 | An existing account is only connected with its password or an open login | PASS, simulated |
| 13 | New accounts are players only | PASS, simulated |
| 14 | No admin or moderator rights through Google | PASS, simulated |
| 15 | XP, points, levels and progress stay | PASS, simulated |
| | **Complete login with a real Google account** | **MANUAL TEST REQUIRED** |

"Simulated" means: the answer of Google was prepared by the test (52 tests). No real account was used.

## 5. Player system

| Function | What was done | Status |
|---|---|---|
| Registration | Empty form, weak password, valid data | PASS |
| Login and logout | Wrong and right password; after logout the data is closed | PASS |
| Password reset | Same answer for known and unknown addresses; new password works, old one does not; the link works once | PASS in the copy |
| Email delivery | `MAIL_MAILER=log`: the message is only written into the log | NOT TESTED |
| Profile | Changed, loaded again, script text stays text | PASS |
| Avatar | New character saved, also shown on the home page | PASS |
| XP, points, levels | After all test play: no total differs from its history, no wrong level | PASS |
| Daily Challenges | Claimed once; a second or too early claim gives nothing | PASS |
| Rewards Vault | Refuses a purchase without enough points | PASS |
| Mood Tracker | One entry, still there after loading again | PASS |
| Community | Post, comment; posts of others cannot be changed | PASS |
| Leaderboard, articles, Play & Learn, library search | Opened and operated | PASS |

## 6. Admin system

| Function | Status |
|---|---|
| Login, logout, Dashboard | PASS |
| Articles: create, submit, return, approve, publish, search, filter | PASS |
| Review Queue, Categories, Game Management | PASS |
| Users: search, second page, read-only | PASS |
| Activity Log, Reports, three kinds of PDF | PASS |
| Administrators | PASS |
| Back to PlaySphere, shared theme | PASS |

**Roles.** All 82 protected admin addresses were requested without a login and as a player. None opened: 80 led to the Admin Login, and 2 answered "not found". The 43 pages were then opened with each role:

| Role | Opened | Refused (403) | Nothing with this number (404) |
|---|---|---|---|
| Super Admin | 40 | 0 | 3 |
| Admin | 29 | 11 | 3 |
| Moderator | 16 | 24 | 3 |

A Moderator cannot open Users, Categories, Review Queue or Administrators. An Admin cannot open Review Queue or Administrators. Eleven forbidden changes were also tried directly; all were refused and nothing changed.

Super Admins and Admins see the email addresses of players in Users. That is intended by the role rules. Passwords are never shown.

The real database has only one administrator, a Super Admin. Admin and Moderator were therefore tested only in the copy.

## 7. Database integrity

Checked on a restored copy of the real database. Only numbers are given here.

| Check | Result |
|---|---|
| Tables / columns / foreign keys | 36 / 273 / 45 |
| Tables without primary key | 0 |
| Foreign keys without index | 0 |
| Records pointing to something missing | 0 |
| Migrations | 20 run, 0 open |
| Players without progress or profile | 0 |
| XP or points that differ from their history | 0 |
| Wrong levels, negative values, double rewards | 0 |
| Double emails or usernames | 0 |
| Passwords without bcrypt | 0 |
| Games | 24, all published |
| Articles | 11: 9 published, 1 pending, 1 draft; all with a category |

**Status: PASS.** Before and after the audit, only the table `sessions` differs, because visits of the website are counted there.

## 8. The 24 games

- **Start:** opens, all files load, draws, reacts to input, Restart and "Library" work, no script error, and leaving gives no XP.
- **Real play:** a script played with real key and mouse events until the game itself reported the win.
- **Reward:** the server booked exactly 150 XP and 75 points.
- **Touch:** emulated by Chrome at 390 pixels, not a real phone.

| Game | Start | Real play | Reward after real play | Touch | Status |
|---|---|---|---|---|---|
| 2048 | PASS | Won | PASS | PASS | PASS |
| 8-Ball Pool | PASS | Won | PASS | PASS | PASS |
| Bingo Neon | PASS | Won | PASS | PASS | PASS |
| Block Blast | PASS | Won | PASS | PASS | PASS after the repair of G1 |
| Bull Rush | PASS | Won | PASS | PASS | PASS |
| Candy Crush | PASS | Won | PASS | PASS | PASS |
| Clatter Street | PASS | NOT TESTED | NOT TESTED | PASS | MANUAL TEST REQUIRED |
| Clumsy Bird | PASS | Won | PASS | PASS | PASS |
| Connect Four | PASS | Won | PASS | PASS | PASS |
| Cyber-Recon | PASS | Won | PASS | PASS | PASS |
| Feather Rally | PASS | Won | PASS | PASS | PASS |
| Lantern Fist | PASS | Fight played, not won | NOT TESTED | PASS | MANUAL TEST REQUIRED |
| Last Delivery | PASS | Lost at 1,470 of 1,600 m | NOT TESTED | PASS | MANUAL TEST REQUIRED |
| Liquid Sort | PASS | Won | PASS | PASS | PASS |
| Match It Up! | PASS | Won | PASS | PASS | PASS |
| Pac-Man | PASS | Won | PASS | PASS | PASS |
| Ping Pong 3D | PASS | Won | PASS | PASS | PASS |
| Snake Rush | PASS | Won | PASS | PASS | PASS |
| Snaker.io | PASS | Opened and steered | No reward, as intended | PASS | PASS |
| Star Circuit | PASS | Won | PASS | PASS | PASS |
| Sudoku | PASS | Won | PASS | PASS | PASS |
| Tic-Tac-Toe | PASS | Won | PASS | PASS | PASS |
| Till Town | PASS | NOT TESTED | NOT TESTED | PASS | MANUAL TEST REQUIRED |
| World Flags Quiz | PASS | Won | PASS | PASS | PASS |

Lantern Fist was won in a test on 28 December 2026. 8-Ball Pool and Pac-Man were won for the first time in this audit.

**Reward rules.** Automatic tests check them for all 23 games with rewards, also for the four without a confirmed win:

- one reward per game and day, at most six a day
- the same result is never counted twice; the database itself refuses it too
- a result after less than 8 seconds gives nothing; Liquid Sort and Sudoku were solved in 5 and 6 seconds by the script and correctly got nothing
- a ticket of another player or game is refused
- Snaker.io never gives a reward

**Not tested:** playing against another person over the internet.

## 9. Screen sizes

Sizes: 360, 390, 768, 1024, 1366 and 1920 pixels, each in dark and light.

| Pages | Views | Status |
|---|---|---|
| 10 pages as a guest | 120 | PASS after the repair |
| 10 pages as a player, with Avatar Studio and two windows | 120 | PASS |
| 26 admin pages | 312 | PASS |
| 24 games (dark theme only) | 144 | PASS |

Searched for: sideways scrolling, parts outside the window, missing pictures, weak contrast, fields and buttons without a name, script errors, and controls covered by something else. Real phones and other browsers: NOT TESTED.

## 10. Security

| Area | Result | Status |
|---|---|---|
| Forged requests (CSRF) | Refused on both sides | PASS |
| Login and sessions | New session at login; cookie not readable by scripts, SameSite | PASS |
| Guessing passwords | Stopped after 5 wrong tries on both sides; at most 30 registrations an hour | PASS |
| Passwords | bcrypt | PASS |
| SQL injection | 13 attempts without effect | PASS |
| Script text (XSS) | Shown as text in posts, articles, profile and search; nothing ran | PASS |
| Data of others | Posts, game tickets, added XP, role or id: refused or ignored | PASS |
| Uploads | Pictures are checked and drawn again; game ZIP files are checked (automatic tests) | PASS |
| Google login | See section 4 | PASS, real login open |
| Private files over the website | `.env`, `.git`, logs and 12 more addresses: not readable | PASS |
| Error pages | No code, no database text | PASS |
| Known weaknesses of packages | `composer audit` and `npm audit`: none | PASS |

Left, none urgent on one computer:

- **S1, low:** most pages have no Content-Security-Policy. The library and uploaded games have one.
- **S2, known:** a person with technical knowledge can report a believable win without playing. The gain is limited to six rewards a day.
- **S3, low:** while `MAIL_MAILER=log` is set, links for a new password are in `storage/logs/laravel.log`. Do not share this file.

## 11. Performance

| Check | Result |
|---|---|
| Real website | 15 pages in 0.06 to 0.65 seconds, while other tests were running |
| Database work per page | 3 to 27 queries, at most 41 ms |
| Home page | 21 own files, 951 KB |
| Largest picture | 235 KB |
| Missing files, double requests, double assets | None |
| Script errors, PHP errors, errors in the Laravel log | None during the tests |

**Status: PASS.** Possible improvements, not faults:

- **P1:** the library reads the list of games three times per visit.
- **P2:** pictures have no long storage time in the browser with the built-in server of PHP.
- **P3:** ten games load parts from other websites, so they need the internet.

The real log holds three errors of 29 December 2026 from the setup of the database, and none since.

## 12. GitHub

| Check | Result |
|---|---|
| Branch and version | `main`, `c44a0f7`, same as on GitHub |
| `.env` | Not tracked, never was |
| App key, database password, Google secret | Not in any tracked file or in the whole history |
| Database files, private keys, logs, private pictures | Never committed |
| Public assets | All 138 tracked |
| Changed by this audit | Nothing on GitHub |

**Status: PASS.** The working folder still holds earlier, uncommitted documents about the database design (`docs/DATABASE_DESIGN.md`, `docs/DATABASE_ERD.md`, `docs/database/`). They were not touched.

## 13. Bugs discovered

| No. | Fault | Weight | State |
|---|---|---|---|
| G1 | **Block Blast ends too early.** When the last piece completes a row, the game checks "No Moves Left" before the row is removed. If another piece only fits into the freed row, the run ends although a move is left. Proven by setting up this position. Place: `placePiece()` in `public/arcade/block-blast.html`; rows are emptied 0.26 seconds after the check | Medium | Repaired after approval |
| W1 | **About page:** at 360 and 390 pixels a character picture covered part of the button "Join the community" | Low | Repaired |
| W2 | The line under a player name in the Leaderboard covers the lower edge of the clickable name. Nothing visible; the name can still be clicked | Very low | Not changed |
| D1 | `PROJECT_LIMITATIONS.md` still says that Google has no settings. `TESTING_REPORT.md` names 18 won games; 8-Ball Pool and Pac-Man are new | Very low | Not changed |

## 14. Bugs safely fixed

**W1:** one rule in `public/css/style.css` (line 55) gives the pictures more distance at 900 pixels and less. Tested again at six sizes in both themes and on the real website; PageTest (14) and LayoutTest (5) passed.

**G1, after the audit and with approval:** `public/arcade/block-blast.html` now empties a completed row at once, before it looks for remaining moves. Only the fading picture comes later. Points, rules and reward are the same. This also removed two related faults: a second piece placed within 0.26 seconds counted the same row twice, and a restart in that moment could delete a new piece.

| Test | Before | After |
|---|---|---|
| The proven position | Run ended wrongly | Run goes on |
| Random play, every move compared with a separate calculation | 2 of 4 runs ended wrongly | 150 runs, 13,330 moves, no wrong end |
| Win message | | Once from 500 points, none below |
| Played with the mouse on the real website as a guest | | 2 wins, each reported once |
| Automatic tests of rewards and games | | 31 passed |

The reward for a logged-in player was booked in a test before this repair. The message to the server is unchanged, so this was not repeated with an account.

## 15. Manual tests required

1. **Google:** log in once with a real account, log out, and log in again. It has to be the same account.
2. **Win once:** Clatter Street, Till Town, Last Delivery and Lantern Fist. Each has to give 150 XP and 75 points.
3. **A real phone**, at least login, library and two games.
4. **Email:** only after a mail account was connected, see `MAIL_AND_CONTACT_GUIDE.md`.
5. **Your own admin login**, because the real password was not used here.

## 16. Remaining risks

- A real Google login may still show a question of the settings at Google, for example missing test users.
- Without the internet, ten games do not work completely.
- The backups are on the same drive as the project. A copy on another drive protects against a broken disk.
- Changes in games can break the message of the win and therefore the reward. Each changed game needs a new test of start, win and reward.
- The website runs with the built-in server of PHP. That is enough for a demonstration, not for the public.

## 17. Overall readiness

| Area | Assessment |
|---|---|
| Website, admin side, database, security on one computer | Ready |
| Google login | Ready for the real test |
| Email and contact form | Not in use |
| Games | Ready to be worked on |
| Public website | Not ready; not part of this audit |

**PlaySphere is ready for the game phase.** The state before it is saved in the backup of section 2.

### Changed by this audit

| | |
|---|---|
| Files | `public/css/style.css` (one rule), `docs/FINAL_PRE_GAME_SYSTEM_AUDIT.md` (new) |
| Games | None during the audit. Afterwards, with approval: `public/arcade/block-blast.html` |
| Database structure and player data | None; only visitor sessions were added |
| GitHub | Nothing during the audit. Afterwards, on request of the project owner: one commit with the three files named here |
