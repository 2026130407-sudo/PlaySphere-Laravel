# Testing Report

**Date:** 29 December 2026 to 2 January 2027. The latest results are in the reports of [Phase 2](PHASE_2_GAME_IMPROVEMENT_REPORT.md), [Phase 3](PHASE_3_RESPONSIVE_AND_FINAL_POLISH_REPORT.md) and [Phase 4](PHASE_4_FINAL_PROJECT_VERIFICATION_REPORT.md). **Computer:** Windows 11, PHP 8.3.33, MySQL 8.4.3, Laravel 13.49.0, Chrome.

**Where:** in temporary MySQL servers made for testing. After the owner's approval, the setup also ran in the owner's MySQL; tests never use it. Pictures and lists of results: [TESTING_EVIDENCE_INDEX.md](TESTING_EVIDENCE_INDEX.md).

**Words used:** *Passed* and *Failed* were carried out. *Blocked* means that something outside the project is missing. *Not tested* means nobody tried.

## 1. Automatic tests

**460 tests with 4,928 checks: all passed** on 2 January 2027. They run on a temporary MySQL server (`php artisan test`).

| Player side | Tests | Admin side | Tests |
|---|---|---|---|
| AccountTest | 17 | LoginTest, RoleTest, AdminAccountTest | 11 + 2 + 10 |
| ProfileTest | 4 | ArticleTest, ArticleContentTest | 12 + 2 |
| GameRewardTest, DailyRewardTest | 11 + 7 | ArticleImageTest, ArticleSearchTest | 4 + 3 |
| SaveAndImportTest, LegacyImportTest | 8 + 4 | WorkflowTest, NotificationTest | 18 + 4 |
| CommunityTest, LeaderboardTest | 8 + 5 | ActivityLogTest, CategoryTest | 6 + 6 |
| PageTest, CatalogueTest | 14 + 7 | ArticlePdfTest, ReportTest, DashboardTest, DatabaseTest | 8 + 5 + 6 + 11 |
| SocialLoginTest | 43 | GameTest, GamePackageTest | 18 + 14 |
| GameLibraryTest | 13 | UserTest, LayoutTest | 10 + 5 |

The numbers count test functions. Some run several times with different data, which gives 460.

## 2. Games

Scripts played the games in Chrome with real key and mouse events, like a person. They read the screen to decide, but never changed a game or its score.

State of 29 December 2026. **Since 2 January 2027 all 23 games with rewards have been won**, see the [Phase 2](PHASE_2_GAME_IMPROVEMENT_REPORT.md) and [Phase 4](PHASE_4_FINAL_PROJECT_VERIFICATION_REPORT.md) reports.

| Result | Games |
|---|---|
| **Passed:** played to a real win; the server booked 150 XP and 75 points | **18:** 2048, Bingo Neon, Block Blast, Bull Rush, Candy Crush, Clumsy Bird, Connect Four, Cyber-Recon, Feather Rally, Lantern Fist, Liquid Sort, Match It Up!, Ping Pong 3D, Snake Rush, Star Circuit, Sudoku, Tic-Tac-Toe, World Flags Quiz |
| **Passed:** opens and reacts to the controls. **Not tested:** a win | **3:** 8-Ball Pool, Last Delivery, Pac-Man |
| **Passed:** opens without errors. **Not tested:** a win | **2:** Clatter Street, Till Town |
| **Passed:** opens; gives no reward by design, because it never ends | **1:** Snaker.io |

In the final test all 24 games were opened again without an error, and 17 of the 18 were won again. Lantern Fist was only played, because the script lost its fights; its win is from the first test of the same day. A win in under 8 seconds and the seventh win of a day brought nothing, as intended.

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
| Contact form | Empty or wrong fields refused; says that nothing is sent | **Passed** |
| Article: create, change, bin, restore, submit, return, correct, approve, read as a player | Every step visible in the history | **Passed** |
| Forbidden pages for each role, and a direct call to approve | 403 | **Passed** |
| Three kinds of PDF | Right content, date, page number | **Passed**, looked at. Long PDFs only by automatic tests |
| All links: 19 for guests, 16 for players | Every address answers | **Passed** |
| Two-player games over the internet | | **Not tested**, a second person is needed |

### Final test by direct requests

On 29 December 2026 the running application was tested once more from outside, without the browser, in a throwaway copy. Every line is in [T05](evidence/T05-final-system-test.txt).

| Part | Checks | Result |
|---|---|---|
| Accounts, sessions, forged requests, profile, all 40 characters | 86 | **Passed** |
| Rewards, limits, equal requests at the same moment, community, ranking, privacy, import, saved games | 116 | **Passed** |
| Every admin address for a guest, a player, Super Admin, Admin and Moderator | 209 | **Passed** |
| Articles, both ways through the workflow, uploads, search, categories, PDFs, notifications, log, accounts | 115 | **Passed** |
| The owner's real website, only reading: 47 addresses, 9 articles, 24 games | | **Passed** |
| 18 tutorial videos and 15 sources of the articles | | **Passed:** all videos exist, 14 sources answered. The page of the CDC refuses scripts, so open it by hand |

## 4. Layout and accessibility

| Test | Result |
|---|---|
| Widths 320, 375, 414, 768, 1024 and 1440 pixels: guest, player, Super Admin, Admin, Moderator; player side in both themes | **Passed:** 486 views checked for sideways scrolling, cut-off parts, names of controls, labels, picture texts, headings, contrast on plain backgrounds, broken pictures and script errors |
| The same 486 views once more in the final test | **Passed** |
| Final test in Chrome, 25 checks: tutorials load nothing from YouTube before the click, contact form, HTML in a post stays text, demo profiles without a rank, chosen character on every page, theme, logout | **Passed** |
| Buttons, fields and pictures that touch or cover each other: 90 views of the player side, 96 of the admin side | **Passed** after two repairs |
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
| Setup in the owner's MySQL, after approval | **Passed:** 32 tables, 15 migrations, 278 values of the 2 old accounts equal, all 247 tests of that time passed there |
| Old database and the other databases before and after | **Passed:** old database identical (221 rows); the others have the same number of tables |
| Login with an old player account in the owner's database | **Passed** for one account: the owner logged in and played, and the game was saved. The second account: **Not tested** |
| Apache refuses `.env`, code, logs, documents and backups | **Passed** |
| 547 picture files equal the originals (SHA-256) | **Passed** |
| Script from another website with a wrong hash | Refused by the browser, as intended: **Passed** |
| `composer audit`, `npm audit` | **Passed:** no known problems |
| Page time with the start file | About 0.06 seconds in one measurement on this computer |
| Another computer, public server, many visitors at once, professional security test | **Not tested** |

### Test of the new admin design and the section Users

On 1 January 2027, in a throwaway copy with made-up players.

| Test | Result |
|---|---|
| One light or dark setting for both sides, 39 checks with real clicks in Chrome: both directions, Admin Login, after login and logout of an administrator and a player, in the account of a player, on a second device, in two open pages, System Default | **Passed** after a repair |
| 41 admin pages as Super Admin in both themes at the six widths, 492 views: sideways scrolling, cut-off parts, size of buttons | **Passed** after two repairs: the tabs on phones, the list of users on tablets |
| The same pages: contrast of text in both themes, also on colour gradients; the menu and the confirmation window at 320 pixels | **Passed** |
| Login page in both themes at the six widths, with the way back to the main website | **Passed** |
| Users: real figures compared with the records, search, filters, order, pages, details, a guest, a player and each role; no request can change a player | **Passed** (UserTest) |
| Whole path of an article from draft to the player side, PDFs, roles, player pages and covers: 44 checks by direct requests | **Passed** |
| A new player: account, rewards, limits, badges, community: 30 checks | **Passed** |
| All 24 games started from their card | **Passed** |
| Admin pages with a screen reader, on a real phone or tablet, in other browsers than Chrome | **Not tested** |

### Test of Game Management

Made on 29 December 2026 on a separate copy of the application with its own database. The game "Catch the Dots" and a second game that attacks on purpose were made for this test. Neither is in the real database.

| Level | What | Result |
|---|---|---|
| Automatic tests | Rights of the three roles at every address, search, filters, pages, form, statuses, versions, rewards, log; 25 kinds of dangerous file names; links, passwords, damaged files, false sizes, ZIP bombs, limits | **Passed**, 128 new tests |
| Browser: upload to play | Log in, form, real upload, refused file with PHP, preview, draft, publish, Game Library, five dots clicked with the mouse, unpublish, old link | **Passed** |
| Browser: rewards | Played and with forged messages: 0 XP, 0 points, 0 completed games | **Passed** |
| Browser: attacks from inside a game, while an administrator and a player were logged in | Cookies, storage, page around it, PlaySphere's data and admin pages, internet, pop-up, form, `eval`, camera, service worker | **Passed:** all refused, in the preview and for players |
| Browser: the game sends its own frame to `/admin/games`, `/profile`, `/api/state` or another website | Not logged in there; the other website is blocked | **Passed** |
| External game | A real https website that allows frames: shown. One that refuses: the frame stays empty and the page explains it | **Passed** |
| Built-in games | All 24 start for a player without an error, and all 24 in the preview | **Passed** |
| 18 pages at 320, 375, 414, 768, 1024 and 1440 pixels | Nothing too wide. Browser windows, not real phones | **Passed**, 108 views |
| Dark and light theme of the player side | Library and player page looked at | **Passed** |
| Migration | Undo and repeat on a database with data, also with the limited rights of the MySQL user: old values equal | **Passed** |
| Older functions | Admin side 44, player side 30, interface 25 checks | **Passed** |
| Large games near 50 MB, games made with Unity or Godot | | **Not tested** |

Repaired during these tests: Sudoku had an empty board in the preview, because its inner page got no storage.

### Test of the login with Google, Facebook and Apple

Made on 29 December 2026 in temporary databases. The providers were **played by prepared answers**.

| Level | What | Result |
|---|---|---|
| Automatic tests | 43 functions: new, returning and cancelled logins, false and used states, missing settings, missing or unconfirmed email, hidden Apple address, false Apple answers, connecting, no admin rights, no foreign addresses | **Passed** |
| Real browser, pretended providers | 25 steps in Chrome, among them the answer of Apple as a form from another website, first password, connecting and disconnecting | **Passed** |
| Design | Login and register at 320, 375, 414, 768, 1024 and 1440 pixels, dark and light; finish page and settings at 3 widths. Browser windows, not real phones | **Passed**, 36 checks |
| Migration | On a database with players: all values equal before and after. Also with the limited rights of the MySQL user | **Passed** |
| Older functions | Admin side 44 checks, player side 30 checks | **Passed** |
| New arrangement, 1 January 2027 | The button for Google below the normal form, one button on each page, both themes, six widths (24 views), switched on and off. Also repeated: all automatic tests, 44 checks of articles and admin side, 30 of a new player, 39 of the shared theme, all 24 games started | **Passed** |
| Connection to the real Google, 1 January 2027 | With invented values: the button opens the page of Google, Google refuses the invented client ID, PlaySphere explains a refused answer, `google:check` names the wrong value | **Passed** |
| **Real login at Google, Facebook and Apple** | Needs the owner's settings | **Blocked, not tested** |

Repaired during these tests: a writing error in `profile.js`, the link to the connected accounts on an open profile page, and the height of one button at 320 pixels.

### Test of the new game covers

Made on 29 December 2026, after the 24 covers replaced the symbols. Everything that writes data ran in temporary databases.

| Test | Result |
|---|---|
| 24 games, 24 different covers of 960 × 576 pixels, each under its own game; no missing picture | **Passed** |
| Library, Play & Learn, home page and guide at 320, 375, 414, 768, 1024 and 1440 pixels, dark and light: picture, proportions, corners, readable title, button free | **Passed**, 60 views without a remark, no script error |
| 9 category buttons with their numbers, search, zoom under the mouse, "reduced motion" | **Passed** |
| All 24 games started with the button on their card | **Passed**, no error |
| Two games won in the browser (Tic-Tac-Toe, Match It Up!) | **Passed:** 150 XP and 75 points each |
| New player: register, log in and out, avatar, game reward, mood, post, comment, 4 daily challenges, ledger, ranking, refused double claims | **Passed**, 30 of 30 checks |
| Admin side: 3 roles, article from draft to publication, Wellness Articles, 3 kinds of PDF, forbidden pages | **Passed**, 44 of 44 |
| Real phone or tablet | **Not tested**, only window sizes |

### Test of the menu entry "Admin Login"

Made on 29 December 2026 in a temporary database.

| Test | Result |
|---|---|
| Six widths from 320 to 1440 pixels, dark and light: entry visible, nothing covered, no overflow, menu opens and closes | **Passed** |
| Click as a guest and as a logged-in player, from five pages | **Passed:** the existing admin login form, no loop |
| Wrong password; protected admin pages as a player | **Passed:** refused, back to the login form |
| Super Admin logs in, uses the menu entry again, logs out | **Passed:** goes straight to the dashboard while logged in |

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
| Home page at 375 pixels: the two buttons touched and a picture covered a corner | More space, seen in new pictures |
| Profile, Wellness: the number field of "My goals" lay over the button | The field fits its column |
| Header at 375 pixels: only 2 pixels between logo and button | Slightly smaller logo text |
| The contact form said only after sending that it is a demonstration | A line above the button says it before |
| Eight games showed notes of the developers to players, such as "no backend API" | Replaced by text for players; an automatic test looks for them |
| A second double-click on the start file started a second server on the same address | The start file notices it and says that PlaySphere is already running |
| `ASSET_INVENTORY.md` said that all game files are unchanged | Counted again and corrected |
| Tab left the open menu | It stays inside |
| The home page drew its game cards twice while loading, so the new covers could flicker | They are drawn once |
| The label "Earns rewards" broke into two lines at 320 pixels | It stays in one line |
| Safety faults | See [SECURITY_REPORT.md](SECURITY_REPORT.md) |

What is left: [PROJECT_LIMITATIONS.md](PROJECT_LIMITATIONS.md).
