# Gap Analysis

**29 December 2026.** The program was compared with the project prompts, the original website, the IMS566 brief and its own documents. The files and the running program decided, not earlier reports. The state of every requirement is in [REQUIREMENT_TRACEABILITY_MATRIX.md](REQUIREMENT_TRACEABILITY_MATRIX.md).

## 1. Statements that were checked

| Earlier statement | Found |
|---|---|
| 80 routes | 96, none twice: [APPLICATION_STRUCTURE.md](APPLICATION_STRUCTURE.md) |
| 24 games transferred | True. One had been won; now 18 |
| 40 characters, 547 pictures | True: 40 characters. The 547 files are 533 pictures and 14 JSON files, all identical to the originals |
| 150 XP and 75 points for a win | True for 18 games played to the end |
| Backup of 28 December 2026, 4:28 PM Malaysia time, 2 accounts | True, but not the newest state: one saved game and one setting are later |
| Three roles with fixed rights | True, tested for each role |
| Reset links only in the log file | True |
| Contact form is a demonstration | True, and the page says so |
| 29 documents | True, but several statements were out of date. All were read and corrected |

## 2. Gaps that were closed

| Priority | Gap | Main file | Test |
|---|---|---|---|
| Data | Setup started without showing what it does | `setup/setup-database.ps1`: summary, question, `-CheckOnly` | Runs on an empty server |
| Security | Names of other players could carry code in three online games | `public/arcade/*.html` | Browser |
| Security | Reset link could point to a false address | `AppServiceProvider` | `PageTest` |
| Security | A mail fault showed which addresses have an account | `PasswordResetController` | `PageTest`, local test mailbox |
| Security | Admin login: weaker limits than for players | `Admin/LoginRequest` | `LoginTest` |
| Security | A changed player password ended the admin login too | `EndOldLogins` | `LoginTest`, `AccountTest` |
| Security | Error pages could show code (`APP_DEBUG=true` in the example) | `.env.example` | Read |
| Security | Scripts from other websites without a check | 8 games | Chrome, wrong hash refused |
| Function | After a password change, the next action failed | `account.js` | Browser |
| Player side | Keys did not reach a game after opening | `games.js` | 12 games |
| Player side | Demo profiles inside the ranking | `main.js` | Browser |
| Player side | Made-up rivals in 13 games without a label | `ps-bridge.js` | Browser, two widths |
| Player side | No link to the Wellness Articles page | `layout.js` | Links followed |
| Admin side | Author got no message when an article went back to draft | `ArticleWorkflow` | `NotificationTest` |
| Responsive | Three games too wide at 320 pixels | 3 games | Three widths |
| Accessibility | Tab left the open menu | `main.js` | Browser |
| Documents | No troubleshooting, database, email, moderator, evidence and mapping documents | `docs` | Statements checked in the code |

## 3. Gaps that are left

| Feature | Files | Why | What to do | How to test |
|---|---|---|---|---|
| **Blocked:** real emails | `.env` | No mail account | [MAIL_AND_CONTACT_GUIDE.md](MAIL_AND_CONTACT_GUIDE.md), part 2 | Request a link for your own address |
| **Partially implemented:** contact form | `about.blade.php`, `main.js` | The group must decide where messages go | Plan in the same guide, part 3 | Listed there |
| **Not tested:** wins in 5 games | `public/arcade` | Long or difficult for a script | Play them once | Message "+150 XP and +75 PTS" |
| **Not tested:** online games for two | 4 games | A second person is needed | Two computers | Play one round |
| **Not tested:** real phones, other browsers, screen reader | | No devices | Open the website on them; follow [TESTING_PLAN.md](TESTING_PLAN.md) | |
| **Not tested:** setup in the owner's MySQL | `setup` | Needs the owner's approval | [INSTALLATION_GUIDE.md](INSTALLATION_GUIDE.md) | Log in once on both sides |
| **Not implemented:** moderation of players, deleting an account, email confirmation, second factor | | Not required; larger decisions | See [PROJECT_LIMITATIONS.md](PROJECT_LIMITATIONS.md) | New tests |
| **Open:** report parts of the group | [PROJECT_REPORT.md](PROJECT_REPORT.md) | Only the group can write them | Fill in the marked places | Read it together |
