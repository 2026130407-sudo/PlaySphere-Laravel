# Testing Report

**Date:** 29 December 2026. **Computer:** Windows 11, PHP 8.3.33, MySQL 8.4.3, Laravel 13.49.0, Chrome.

**Where:** in temporary MySQL servers made for testing. After the owner's approval, the setup also ran in the owner's MySQL; there, tests use only `playsphere_laravel_test`. Pictures and lists of results: [TESTING_EVIDENCE_INDEX.md](TESTING_EVIDENCE_INDEX.md).

**Words used:** *Passed* and *Failed* were carried out. *Blocked* means that something outside the project is missing. *Not tested* means nobody tried.

## 1. Automatic tests

**246 tests with 3,054 checks: all passed.** They run in a separate test database (`php artisan test`).

| Player side | Tests | Admin side | Tests |
|---|---|---|---|
| AccountTest | 17 | LoginTest, RoleTest, AdminAccountTest | 11 + 2 + 10 |
| ProfileTest | 4 | ArticleTest, ArticleContentTest | 12 + 2 |
| GameRewardTest, DailyRewardTest | 11 + 7 | ArticleImageTest, ArticleSearchTest | 4 + 3 |
| SaveAndImportTest, LegacyImportTest | 8 + 4 | WorkflowTest, NotificationTest | 18 + 4 |
| CommunityTest, LeaderboardTest | 8 + 5 | ActivityLogTest, CategoryTest | 6 + 6 |
| PageTest, CatalogueTest | 12 + 5 | ArticlePdfTest, ReportTest, DashboardTest, DatabaseTest | 8 + 5 + 6 + 11 |

The numbers count test functions. Some run several times with different data, which gives 246.

## 2. Games

Scripts played the games in Chrome with real key and mouse events, like a person. They read the screen to decide, but never changed a game or its score.

| Result | Games |
|---|---|
| **Passed:** played to a real win; the server booked 150 XP and 75 points | **18:** 2048, Bingo Neon, Block Blast, Bull Rush, Candy Crush, Clumsy Bird, Connect Four, Cyber-Recon, Feather Rally, Lantern Fist, Liquid Sort, Match It Up!, Ping Pong 3D, Snake Rush, Star Circuit, Sudoku, Tic-Tac-Toe, World Flags Quiz |
| **Passed:** opens and reacts to the controls. **Not tested:** a win | **3:** 8-Ball Pool, Last Delivery, Pac-Man |
| **Passed:** opens without errors. **Not tested:** a win | **2:** Clatter Street, Till Town |
| **Passed:** opens; gives no reward by design, because it never ends | **1:** Snaker.io |

For all 23 games with rewards, automatic tests check what the server does with a win.

## 3. Browser tests

| Test | Expected | Result |
|---|---|---|
| Register, log in, log out | Profile starts at 0 XP | **Passed** |
| Change password, then use the page without reloading | Later actions still work; old password refused | **Passed** |
| Two tabs with the same account; logging out in one | The other notices it | **Passed** |
| Reset link by email to a test mailbox on this computer | One email, only to the known address; link works once | **Passed** |
| Reset link to a real mailbox | Email arrives | **Blocked:** no mail account |
| Mood, avatar, post, daily challenges after one win | 150 + 50 + 30 + 460 = 690 XP, 75 points | **Passed** |
| Winning too fast (Liquid Sort in 3 seconds) | No reward, message "too quick" | **Passed** |
| Guest progress: preview, import, second import refused | Added once | **Passed** |
| Leaderboard and demo profiles | Only registered players have a rank | **Passed** after a repair |
| Tutorial | No video before the click | **Passed** |
| Contact form | Says that nothing is sent | **Passed** |
| Article: create, change, bin, restore, submit, return, correct, approve, read as a player | Every step visible in the history | **Passed** |
| Forbidden pages for each role, and a direct call to approve | 403 | **Passed** |
| Three kinds of PDF | Right content, date, page number | **Passed**, looked at. Long PDFs only by automatic tests |
| All links: 19 for guests, 16 for players | Every address answers | **Passed** |
| Two-player games over the internet | | **Not tested**, a second person is needed |

## 4. Layout and accessibility

| Test | Result |
|---|---|
| Widths 320, 375, 414, 768, 1024 and 1440 pixels: guest, player, Super Admin, Admin, Moderator; player side in both themes | **Passed:** 486 views checked for sideways scrolling, cut-off parts, names of controls, labels, picture texts, headings, contrast on plain backgrounds, broken pictures and script errors |
| 24 games at 320, 414 and 768 pixels | **Passed** after repairs in three games |
| Immersive Mode at the six widths | **Passed:** the whole character is visible, with the feet |
| Keyboard: skip link, visible focus, menu, windows, Escape | **Passed** after a repair |
| Keys reach a game right after opening | **Passed** after a repair, 12 games tried |
| Contrast of text on pictures and colour gradients | **Not tested** |
| Screen reader, real phone or tablet, other browsers than Chrome | **Not tested.** The widths are window sizes, not devices |

## 5. Data, setup and safety

| Test | Result |
|---|---|
| Setup script on an empty server: check only, complete run, second run refused, wrong password, answer "no" | **Passed** |
| Fresh copy of the repository in another folder of this computer: `composer install`, `npm install`, `npm run build`, start without `.env` | **Passed** after a repair |
| Import of the 2 old accounts, compared with the old server: 283 values | **Passed** |
| Backup and restore into another database: 32 tables, 34 foreign keys | **Passed**, identical |
| All 15 migrations undone and run again in a test database | **Passed** |
| MySQL user cannot delete tables or reach other databases | **Passed** |
| Setup in the owner's MySQL, after approval | **Passed:** 32 tables, 15 migrations, 278 values of the 2 old accounts equal, all 246 tests passed there |
| Old database and the other databases before and after | **Passed:** old database identical (221 rows); the others have the same number of tables |
| Login with an old player account in the owner's database | **Not tested:** only the players know their passwords |
| Apache refuses `.env`, code, logs, documents and backups | **Passed** |
| 547 picture files equal the originals (SHA-256) | **Passed** |
| Script from another website with a wrong hash | Refused by the browser, as intended: **Passed** |
| `composer audit`, `npm audit` | **Passed:** no known problems |
| Page time with the start file | About 0.06 seconds in one measurement on this computer |
| Another computer, public server, many visitors at once, professional security test | **Not tested** |

## 6. Faults found by testing and repaired

| Fault | Repair |
|---|---|
| Keys did nothing in a game until the player clicked into it | The game gets the keyboard when it opens |
| Demo profiles stood between real players in the ranking | They have their own list without ranks |
| Tables inside 13 games showed made-up names without saying so | A line above the table says it |
| If the mail server did not answer, a known address got an error page and an unknown one did not | The email is sent after the answer; the fault goes into the log |
| After a password change, the next action failed until the page was reloaded | The page gets a new token |
| No link led to the Wellness Articles page | Entry in the menu |
| `composer install` stopped with an error on a new computer, because no `.env` exists there yet | The program now assumes its own database name and limited user, never `root` |
| Three games were too wide for 320 pixels | Columns can shrink |
| Tab left the open menu | It stays inside |
| Safety faults | See [SECURITY_REPORT.md](SECURITY_REPORT.md) |

What is left: [PROJECT_LIMITATIONS.md](PROJECT_LIMITATIONS.md).
