# Phase 4: Final Project Verification Report

**2 January 2027.** PlaySphere is a digital wellness gaming platform with a Laravel-powered game and player management backend.

**Result:** all functions that can be tested on this computer work. No program fault was found, so no program code was changed. Documents that were out of date were corrected. Open are a complete login with a real Google account, the test on real devices, and the parts of the report that only the group can write.

| Status | Meaning |
|---|---|
| **PASSED** | Tested with the evidence named here |
| **FIXED AND VERIFIED** | A fault was found, corrected and checked |
| **NOT TESTED** | No test, reason given |
| **NEEDS USER ACTION** | Only the owner or the group can do it |
| **NEEDS ATTENTION** | Works, but has a known limit |

## How it was tested

- All tests that write data used a **separate copy** with its own temporary MySQL server. The real database was only read.
- **Automated:** 460 of 460 tests with 4,928 checks passed.
- **By scripts in a real Chrome** (automated too, but through the pages like a person): registration, login, games, profile, community, the whole article process, Users, Game Management, PDF.
- **By eye:** selected screens, two PDF files, the ERD, one page of the Word draft.
- **No person** played through the complete website, and no real phone or tablet was used.

## 1. Project inventory

### Player side

| Module | Feature | Route | Expected | Actual result | Status | Remaining issue |
|---|---|---|---|---|---|---|
| Home Sanctuary | Start page, today's status | `/` | Opens for guests and players, right numbers | As expected | PASSED | |
| About | Purpose | `/about` | Opens in both themes | As expected | PASSED | |
| Game Library | 24 cards, search, categories | `/games` | All games, search finds | 24 cards, search right | PASSED | |
| Games | Open, play, restart, back | `/games?play=…` | Each game starts and reacts | 24 of 24, section 5 | PASSED | Some load parts from the internet |
| Registration | Form, checks | `/register` | Account with 0 XP, clear messages | As expected | PASSED | |
| Login, logout | Name or email | `/login` | Login, limit for guessing, logout | As expected | PASSED | |
| Password reset | Link works once | `/forgot-password` | New password works, old one refused | As expected; link read from the log file | NEEDS ATTENTION | No mail account, so no email is sent |
| Google Sign-In | Login with Google | `/auth/google` | Account opened or created | Google's login page opens, rest simulated | NEEDS USER ACTION | Section 4 |
| Profile | Change name and text | `/profile` | Saved, text stays text | As expected | PASSED | |
| Dashboard | XP, points, level, history | `/profile` | Same numbers as the database | Equal to ledger and admin side | PASSED | |
| Avatar Studio | Choose a character | `/profile` | Choice saved and shown | As expected | PASSED | |
| Immersive Mode | Character beside the game | button in the top bar | Opens, character shown | Phase 3, current code | PASSED | |
| Community | Posts, comments, likes | `/community` | Write, only own posts changed | As expected | PASSED | No moderation on the admin side |
| Leaderboard | Order by XP | `/community` | Real players, demo profiles labelled | As expected | PASSED | |
| Daily Challenges | Claim after the task | `/` | Once a day, only after the task | Automated tests | PASSED | |
| Rewards Vault | Badges for points | `/profile` | Price taken from the points, XP stays | Automated tests, page opened | PASSED | |
| Achievements | From real activity | `/profile` | Nothing without activity | As expected | PASSED | |
| Play & Learn | 24 guides | `/learn` | A guide for each game | 24 guides | PASSED | Videos for 18 games |
| Wellness Articles | List, search | `/articles` | Only published articles | 9 articles, drafts hidden | PASSED | |
| Article details | Text, sources | `/articles/…` | Sources shown | As expected | PASSED | |
| Contact Us | Form | `/about` | Honest about what it does | Says that it is a demonstration | NEEDS ATTENTION | Sends nothing |
| Dark and Light Mode | Switch | every page | Choice kept | As expected | PASSED | |

### Admin side

| Module | Feature | Route | Expected | Actual result | Status | Remaining issue |
|---|---|---|---|---|---|---|
| Admin Login | Own login | `/admin/login` | Players refused, guessing limited | As expected | PASSED | |
| Dashboard | Numbers, queue | `/admin/dashboard` | Equal to the database | Equal | PASSED | |
| Articles | Create, read, update, delete | `/admin/articles` | Saved, delete goes to the bin | As expected, restored | PASSED | |
| All Articles | Search, filter | `/admin/articles` | Right results | As expected | PASSED | |
| My Submissions | Own articles with comments | `/admin/submissions` | Author reads the comment | As expected | PASSED | |
| Review Queue | Approve, return | `/admin/reviews` | Only Super Admin | Admin and Moderator get 403 | PASSED | |
| Categories | Create, rename | `/admin/categories` | Saved | As expected | PASSED | |
| Game Management | Status, publish, upload | `/admin/games` | Unpublished games disappear | 24 → 23 → 24 in the test copy | PASSED | |
| Users Management | Search, filter, order, details | `/admin/users` | Read only, right numbers | As expected | PASSED | Cannot block players, by design |
| Activity Log & Reports | Log, four reports | `/admin/activity-log`, `/admin/reports` | Real entries, filters | As expected | PASSED | |
| Administrators | Create, block, password | `/admin/admins` | Only Super Admin | As expected | PASSED | |
| Role permissions | Three roles | all | Server refuses | 72 of 72 checks right | PASSED | |
| Approval workflow | Draft to Published | | Every step recorded | Section 3 | PASSED | |
| PDF export | Article, list, reports | buttons | Same content and filter | Section 10 | PASSED | |

## 2. Player module results

The complete way was tested: register, log in, open a game, finish it, get the reward, see it in the dashboard, challenges, leaderboard.

| Rule | Result |
|---|---|
| A win gives 150 XP and 75 points | PASSED |
| Same game again on the same day | PASSED: no second reward |
| At most six rewarded games a day | PASSED (automated test) |
| Opening a game alone | PASSED: 0 XP |
| Snaker.io | PASSED: no reward, by design |
| Invented score, false ticket, ticket of another player | PASSED: refused |
| Balance equals the sum of the ledger and the number on the admin side | PASSED |
| Player sees or changes data of another player | PASSED: not possible |

## 3. Admin module results

- **Draft → Pending → Published:** PASSED.
- **Pending → Returned with comment → corrected → Pending → Published:** PASSED. Returning without a comment is refused.
- The history shows each step with person, time and comment. The Super Admin and the author were notified.
- An article cannot be changed while it waits for review. Players see it only after approval.
- The activity log contained every step. No entry was made by hand.

## 4. Google Sign-In

| Point | Evidence | Status |
|---|---|---|
| Button on Login and Register, in both themes | Real website | PASSED |
| Leads to the login page of Google | Real website | PASSED |
| Client ID, secret and callback accepted by Google | `php artisan google:check` | PASSED |
| Protection with state and PKCE, only name and email requested | Real website | PASSED |
| New player, returning player, existing address, cancelled login, no admin rights, no token stored, logout | Automated tests with **simulated** answers of Google | PASSED |
| **Complete login with a real Google account** | No real login is recorded in the database yet | **NEEDS USER ACTION** |

Steps: [SOCIAL_LOGIN_SETUP_GUIDE.md](SOCIAL_LOGIN_SETUP_GUIDE.md), "Test with your real Google account". Facebook and Apple have no settings. They are not part of this verification.

## 5. All 24 games

Each game was opened, started, operated, restarted and left in Chrome without a program error. "Won" means: a script reached the goal, and the server booked 150 XP and 75 points in a test database.

| Game | Won | | Game | Won |
|---|---|---|---|---|
| 2048 | Phase 3 | | Lantern Fist | Phase 4 |
| Ball Pool | Phase 4 | | Last Delivery | Phase 3 |
| Bingo | Phase 4 | | Liquid Sort | Phase 3 |
| Block Blast | Phase 4 | | Match It Up! | Phase 3 |
| Bull Rush | Phase 3 | | Pac-Man | Phase 3 |
| Candy Crush | Phase 3 | | Ping Pong | Phase 3 |
| Clatter Street | Phase 4 | | Snake Rush | Phase 3 |
| Clumsy Bird | Phase 3 | | Snaker.io | No reward, by design |
| Connect Four | Phase 4 | | Star Circuit | Phase 4 |
| Cyber Recon | Phase 4 | | Sudoku | Phase 3 |
| Feather Rally | Phase 4 | | Tic-Tac-Toe | Phase 4 |
| | | | Till Town | Phase 4 |
| | | | World Flags Quiz | Phase 3 |

**Status: PASSED, 24 of 24.** The program code did not change after Phase 3. Block Blast and Till Town needed several attempts. In Block Blast the test script had read some pieces wrongly and stopped; the game itself was right. Whether the games are easy, hard or fun for people was not tested.

## 6. Responsive testing

| Test | Status |
|---|---|
| 14 screen sizes from 320 × 568 to 1920 × 1080, both themes, simulated touch in Chrome | PASSED in [Phase 3](PHASE_3_RESPONSIVE_AND_FINAL_POLISH_REPORT.md). No page or style changed since |
| Registration, login and all 24 games at 390 × 844 through a network name instead of `localhost`, as a phone would use it | PASSED, 28 of 28 |

## 7. Real devices

| Device | Status |
|---|---|
| Android phone, iPhone, iPad, Safari, Firefox | **NOT TESTED**, no devices available. NEEDS USER ACTION: [REAL_DEVICE_TEST_CHECKLIST.md](REAL_DEVICE_TEST_CHECKLIST.md) explains how to open the local website over the same Wi-Fi |

## 8. Database and ERD

| Check | Result | Status |
|---|---|---|
| Real database compared with the migrations | 36 tables, 273 columns, 45 foreign keys, 109 indexes: identical | PASSED |
| Records without their parent | 0 | PASSED |
| Master ERD, ten module ERDs, complete PDF | All tables and relationships present | PASSED |
| DBML | Same tables, columns and references | PASSED |
| Table reference | All columns described | PASSED |
| Real data before and after Phase 4 | Only login sessions differ | PASSED |

Files: [complete PDF](database/erd/playsphere_erd_complete.pdf), [master ERD](database/erd/playsphere_erd_master_overview.png), [explanations](DATABASE_ERD.md), [data dictionary](DATA_DICTIONARY.md). The diagrams needed no change, and the database was not changed.

**The main relationships**

- One player (`users`) has one profile and one progress record, and many opened games, results and rewards.
- One game has many opened games (`game_plays`) and results (`game_completions`). Each result belongs to one opened game.
- `reward_transactions` is the ledger. Player and reference are unique together, so a reward cannot be booked twice.
- One administrator has one role. An article belongs to a category and has sources and a history of every approval step.

## 9. Security

| Check | Result | Status |
|---|---|---|
| `.env`, keys, backups, logs in the repository or its history | None. The real secret values occur in no commit | PASSED |
| Private files through the website | 404 | PASSED |
| Roles and direct requests | 72 of 72 right | PASSED |
| Forged requests (CSRF), script text, SQL text | Refused or shown as plain text | PASSED |
| Passwords | Stored as bcrypt hash, five wrong attempts lock for 15 minutes | PASSED |
| Sessions | New after login, cookie not readable for scripts | PASSED |
| Known problems in packages | Composer and npm report none | PASSED |
| Content Security Policy for all pages; https | Not set up; sensible with a public server | NEEDS ATTENTION before going online |

No vulnerability was found. This is a check within the project, not a certification.

## 10. PDF and reports

PASSED: one article, the article list with a filter, and the four reports (summary, categories, submissions, reviews). The contents and filters are right, and no password or email address is in them.

## 11. Documentation

| Document | Status |
|---|---|
| Overview, architecture, requirements mapping, limitations, handover, GitHub guide and others: old statements about a private repository, Google, game wins and the scope of the admin side | FIXED AND VERIFIED |
| [Demonstration guide](DEMONSTRATION_GUIDE.md): 22 steps, why Laravel, how the database supports the games, quick help | FIXED AND VERIFIED |
| Player, Administrator and Moderator Manual, installation, troubleshooting, data dictionary | PASSED, troubleshooting extended |
| Report draft in Word, [PlaySphere-IMS566-Report-Draft.docx](report/PlaySphere-IMS566-Report-Draft.docx): created again, opens in Word with 35 pages | NEEDS USER ACTION: yellow places |
| Links between all documents | PASSED |

## 12. Commits

| Commit | Content |
|---|---|
| `0f38d32` | State before Phase 4 |
| `dbd6fff` | Documents brought up to date |
| `471bd82` | Demonstration guide, presentation guide, troubleshooting |
| The commit that adds this file | This report |

## 13. Outstanding issues

| Issue | Severity | Status |
|---|---|---|
| Complete login with a real Google account not confirmed | Medium: only if it is shown in the demonstration | NEEDS USER ACTION |
| Real phones, tablets and other browsers | Medium | NOT TESTED |
| No emails are sent | Low for a local demonstration | NEEDS ATTENTION |
| The contact form sends nothing and says so | Low | NEEDS ATTENTION |
| Some games and the fonts need the internet | Low: games without internet are listed in the demonstration guide | NEEDS ATTENTION |
| Origin of three article pictures (`game.jpg`, `healthy.jpg`, `mentalHealth.jpg`) not recorded, see [ARTWORK_ATTRIBUTION.md](ARTWORK_ATTRIBUTION.md) | Medium: the repository is public | NEEDS USER ACTION |
| The repository has no licence | Low | NEEDS USER ACTION |

## 14. What the owner and the group do

1. Log in once with a real Google account (section 4).
2. Test on a real phone or tablet (section 7).
3. Complete the yellow places in the Word draft: names, roles, contact, reflection, statement about AI. Do this only in the submitted file, **not in the public repository**.
4. Compare the draft with the assignment sheet and your lecturer's rules about AI.
5. Write down where the three article pictures come from, or replace them.
6. Practise the demonstration once with [DEMONSTRATION_GUIDE.md](DEMONSTRATION_GUIDE.md).

## 15. Readiness for IMS566

| Area | Assessment |
|---|---|
| System (CRUD, approval, roles, search, reports, PDF, responsive) | Ready |
| Database, ERD, technical documents, manuals | Ready |
| GitHub | Ready, public |
| Demonstration on this computer | Ready after one rehearsal |
| Written report | Not ready: the personal parts are missing |
| Real Google login, real devices | Open |

**PlaySphere is technically ready for the demonstration. The submission is complete as soon as the group has finished its parts in section 14.**
