# Security Report

**Date:** 29 December 2026, checked again on 2 January 2027. This is a self-check by the developers, not a professional security test.

## Protection

| Risk | Protection | Checked by |
|---|---|---|
| Guessing passwords | bcrypt with 12 rounds. In 15 minutes: 5 wrong logins for one account from one connection, 50 for one account from everywhere, and 40 (players) or 30 (administrators) from one connection. Every failure gives the same answer in the same time, also for unknown accounts. Failed logins on the admin side are logged without the email address | `AccountTest`, `LoginTest` |
| Password reset | Same answer for known and unknown addresses; link works once, for 60 minutes; only a hash is stored; 6 requests a minute; the address in the link comes from the settings, not from the request | `PageTest` |
| Forged requests from other websites | Laravel's check of the origin and security token. The player API also needs JSON, its own header and the token of the open page | `AccountTest`, `LoginTest` |
| Taking over an account through Google, Facebook or Apple | State, PKCE and nonce; the person is recognised by the provider's account number, never by email; connecting needs the password or an open login; no tokens stored; own limit of 20 requests a minute; never an administrator. Tested with prepared answers; the real Google accepts the settings, a complete real login is not confirmed yet | `SocialLoginTest` |
| SQL injection | Values are always passed separately from the commands | `ProfileTest`, `ArticleSearchTest` |
| Scripts in texts (XSS) | All texts are shown as text; links of sources must begin with http or https | `CommunityTest`, `ArticleTest`, `PageTest` |
| Changing the records of others | Every request checks the owner or the role on the server | `CommunityTest`, `RoleTest`, `WorkflowTest` |
| Invented game results | See [GAME_REWARD_RULES.md](GAME_REWARD_RULES.md) | `GameRewardTest` |
| Changed guest data | Checked record by record, never ranks | `SaveAndImportTest` |
| Harmful uploads | Only JPG, PNG and WebP up to 4 MB; drawn again; random name; private folder; players only get pictures of published articles | `ArticleImageTest` |
| Harmful uploaded games | ZIP file checked before unpacking (names, types, content, limits), private folder, signed addresses that end, sandbox without own origin, Content Security Policy for one folder, no rewards. See [GAME_MANAGEMENT_GUIDE.md](GAME_MANAGEMENT_GUIDE.md) | `GamePackageTest`, `GameLibraryTest`, tried in Chrome with an attacking game |
| Stolen login | Cookie not readable by scripts, SameSite; new session number at login; players are logged out when the browser closes or after one day without use, administrators after 60 minutes without use ("Keep me logged in" switches both off); a changed password ends the logins on other devices, but only on the side it belongs to | `AccountTest`, `AdminAccountTest` |
| Flood of requests | 300 requests a minute per player and 1,200 per connection; own limits for registering (30 an hour), posts, comments, moods, imports and password changes | `AccountTest`, `CommunityTest` |
| Wrong or emptied database | Only two database names are accepted; commands that empty a database are off; the MySQL user cannot delete tables of the real database | `DatabaseTest`, tried by hand |
| Private files through Apache | `.env`, code, logs, documents and the backup folder answer 403; no file lists | Tried by hand |
| Private pages kept by the browser or shown inside another website | `Cache-Control: no-store`, `X-Frame-Options`, `X-Content-Type-Options` and `Referrer-Policy` on all pages of both sides | `PageTest`, `LoginTest` |
| Changed scripts from other websites | Scripts with a fixed version carry a hash (SRI); the browser refuses a changed file. Tried with a wrong hash: refused | Tried in Chrome |

In the final test, 526 requests or groups of requests were sent to a running copy, among them attacks: missing login, foreign records, forged and repeated requests, 12 equal requests at the same moment, SQL and HTML as text, and harmful files. None succeeded. List: [T05](evidence/T05-final-system-test.txt).

**Check of 2 January 2027:** all 460 automatic tests, 72 checks of roles and attacks by direct requests, and a search through the complete Git history passed. No secret, backup or data of a player is in the repository. `.env`, logs and program files answer 404 on the running website, error pages show no details, and `composer audit` and `npm audit` report no known problems. No new fault was found.

## Found and repaired during this project

| Finding | Repair |
|---|---|
| Security notices of 28 December 2026 for `egulias/email-validator`, `league/commonmark` and `masterminds/html5` | Updated to 4.0.7, 2.12.0 and 2.14.0. `composer audit` and `npm audit` report no known problems on 29 December 2026 |
| Apache showed lists of the files in `public/css` and `public/assets` | Switched off in `public/.htaccess` |
| After a password reset, a login of another account in the same browser stayed open | The login is ended |
| If the mail server did not answer, a known address got an error page and an unknown one did not | The email is sent after the answer |
| Three games put names or messages of the other player into the page as HTML (Connect Four, Bingo, Tic-Tac-Toe) | Shown as text; messages from the other player are checked |
| The link for a password reset used the address of the request | It uses `APP_URL` |
| A password change of a player also ended the login on the admin side in the same browser | Only the side it belongs to |
| Without scripts, the login form could have put the password into the address | All forms send with POST |
| Administrators: five attempts a minute, no limit for one connection | Same kind of limits as for players, 15 minutes |
| `APP_DEBUG=true` in the example settings | `false`, because error pages with code can show private data |
| Answers named the PHP version | Switched off in `start-playsphere.bat` |

## Compared with the OWASP Top 10:2025

The list is from https://top10.owasp.org/2025/, read on 29 December 2026. This is our own comparison, not a certificate.

| Category | In PlaySphere | Left |
|---|---|---|
| A01 Broken access control | Every request is checked on the server: login, role, owner | |
| A02 Security misconfiguration | Debug off, safe headers, no file lists, limited MySQL user | No Content-Security-Policy |
| A03 Software supply chain | Fixed versions in `composer.lock` and `package-lock.json`, both audits clean, hashes for fixed CDN scripts | Tailwind and Firebase without hash |
| A04 Cryptographic failures | bcrypt, hashed reset tokens, no secrets in the code | HTTPS is needed on a public server |
| A05 Injection | Values are sent separately from SQL; texts are escaped | |
| A06 Insecure design | Ledger, limits, approval by a second step | A believable score can be invented |
| A07 Authentication failures | Limits, same answers, new session at login | No second factor, no email confirmation |
| A08 Software or data integrity | Guest data and results of games are checked | |
| A09 Logging and alerting | Activity log, log of refused rewards and failed admin logins | Nobody is alerted automatically |
| A10 Exceptional conditions | Everything belonging together is saved together or not at all; own error pages without details | |

## Personal data

| Data | Who can see it |
|---|---|
| Email, name, date of birth, gender | Only the player |
| Moods, activity, saved games | Only the player |
| Username, character, level, posts | Everyone, unless the player chooses Private |

The ZIP files of the old projects contain a settings file with a password, and the backup file contains real accounts. **Do not hand them in, share them or upload them.**

## Known limits

- No check with a one-time code (two-factor login) and no confirmation of the email address.
- Ten games load scripts from other websites (CDN), and the fonts come from Google. These servers see the visitor's address. Two kinds of scripts cannot carry a hash: Tailwind (Tic-Tac-Toe, Bingo, Cyber-Recon, Snaker.io, World Flags Quiz) and Firebase (Tic-Tac-Toe).
- The 24 built-in games run under the same address as the pages, so a harmful file in `public/arcade` could act for the logged-in player. Never copy a game there; upload it in Game Management.
- Uploaded games are separated by the browser's sandbox, not by a second domain. For a public website use an own domain for them. The sandbox does not cover every technical way out, for example WebRTC.
- Nobody can moderate players from the admin side yet: no page to hide a post or block a player. A player cannot delete the account by themself.
- A believable game score can still be invented, see the reward rules.
- No full Content-Security-Policy for the pages and the built-in games (uploaded games have one), because the games use scripts inside their pages.
- Before a public start: [DEPLOYMENT_GUIDE.md](DEPLOYMENT_GUIDE.md) and a check by an experienced person.
