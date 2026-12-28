# Research References

Everything was opened on **29 December 2026**. "No date" means that the page shows no date of publication.

## 1. Sources and what they changed

| Topic | Source | Finding | Effect on PlaySphere |
|---|---|---|---|
| PHP version | PHP, *Supported Versions*, https://www.php.net/supported-versions.php (no date) | PHP 8.3 gets security fixes until 31 December 2027, PHP 8.4 until 31 December 2028 | PHP 8.3 stays; a change to 8.4 should follow before 2028 |
| Laravel version | Laravel, *Release Notes 13.x*, https://laravel.com/docs/13.x/releases (no date) | Laravel 13 needs PHP 8.3 and gets security fixes until 17 March 2028; Laravel 12 until 24 February 2027 | Laravel 13 |
| Two kinds of users | Laravel, *Authentication*, https://laravel.com/docs/13.x/authentication (no date) | Guards separate logins; other devices can be logged out after a password change | Guards `player` and `admin` |
| Forged requests | Laravel, *CSRF Protection*, https://laravel.com/docs/13.x/csrf (no date) | Laravel first checks where a request comes from, then a token | Used for all forms and the player API |
| Sessions, limits, reset | Laravel documentation 13.x: *Session*, *Rate Limiting*, *Resetting Passwords*, *File Storage*, *Database: Migrations*, *Database Testing* (no date) | Built-in functions are sufficient | No extra package |
| Password storage | OWASP, *Password Storage Cheat Sheet*, https://cheatsheetseries.owasp.org/cheatsheets/Password_Storage_Cheat_Sheet.html (no date) | bcrypt: at least 10 rounds, at most 72 bytes; Argon2id is preferred for new systems | bcrypt with 12 rounds, because old passwords must keep working |
| Password reset | OWASP, *Forgot Password Cheat Sheet*, https://cheatsheetseries.owasp.org/cheatsheets/Forgot_Password_Cheat_Sheet.html (no date) | Same answer for known and unknown addresses; links work once and expire | Done, 60 minutes |
| Uploads | OWASP, *File Upload Cheat Sheet*, https://cheatsheetseries.owasp.org/cheatsheets/File_Upload_Cheat_Sheet.html (no date) | Check the type, use a random name, draw pictures again, store them outside the public folder | Pictures of articles |
| Largest risks | OWASP, *Top 10:2025*, https://top10.owasp.org/2025/ (2025) | Access control and wrong settings come first | Comparison in [SECURITY_REPORT.md](SECURITY_REPORT.md) |
| Login limits | OWASP, *Authentication Cheat Sheet*, https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html (no date) | Count failures for the account, not only for the address; same answer for every failure | Three limits on both sides |
| Sessions | OWASP, *Session Management Cheat Sheet*, https://cheatsheetseries.owasp.org/cheatsheets/Session_Management_Cheat_Sheet.html (no date) | New number at login; end after 15 to 30 minutes without use for low risk | New number: done. Administrators have 60 minutes, so that a long article is not lost; set `ADMIN_IDLE_MINUTES=30` in `.env` for a public server |
| Scripts from other websites | MDN, *Subresource Integrity*, https://developer.mozilla.org/en-US/docs/Web/Security/Subresource_Integrity (14 April 2026) | The browser refuses a file whose hash does not fit | Hashes in 8 games |
| Windows that open | W3C, *Dialog (Modal) Pattern*, https://www.w3.org/WAI/ARIA/apg/patterns/dialog-modal/ (no date) | Tab stays inside, Escape closes | Menu and windows |
| App passwords | Google, *Sign in with app passwords*, https://support.google.com/accounts/answer/185833 (no date) | Need 2-Step Verification; Google does not recommend them in most cases | [MAIL_AND_CONTACT_GUIDE.md](MAIL_AND_CONTACT_GUIDE.md) |
| Licence | GitHub Docs, *Licensing a repository*, https://docs.github.com/en/repositories/managing-your-repositorys-settings-and-features/customizing-your-repository/licensing-a-repository (no date) | Without a licence, all rights stay with the authors | [GITHUB_GUIDE.md](GITHUB_GUIDE.md) |
| File sizes | GitHub Docs, *About large files on GitHub*, https://docs.github.com/en/repositories/working-with-files/managing-large-files/about-large-files-on-github (no date) | Warning above 50 MiB, refused above 100 MiB | No file is that large |
| Rules in the database | MySQL 8.4 Manual, *CHECK Constraints*, https://dev.mysql.com/doc/refman/8.4/en/create-table-check-constraints.html (no date) | MySQL enforces them | Points and saved data |
| Two clicks at once | MySQL 8.4 Manual, *Locking Reads*, https://dev.mysql.com/doc/refman/8.4/en/innodb-locking-reads.html (no date) | `SELECT ... FOR UPDATE` locks the rows it reads | Rewards and review of articles |
| Accessibility | W3C, *WCAG 2.2*, https://www.w3.org/TR/WCAG22/ (12 December 2024) | No sideways scrolling at 320 pixels (1.4.10); enough contrast | Tests at 320 pixels and of contrast |

## 2. Packages

Versions, dates, licences and requirements come from Packagist (https://packagist.org) and npm (https://www.npmjs.com).

| Package | Purpose | Newest version, date | Needs | Licence | Decision |
|---|---|---|---|---|---|
| `laravel/framework` | Framework | 13.49.0, 22 December 2026 | PHP 8.3 | MIT | **Used** |
| `barryvdh/laravel-dompdf` | PDF export | 3.1.2, 21 February 2026 | PHP 8.1, Laravel 9 to 13 | MIT; its part dompdf LGPL-2.1 | **Used.** Works without another program |
| `bootstrap` | Admin design | 5.3.9 | | MIT | **Used** |
| `vite` | Builds the styles | 8.4.6 | Node.js | MIT | **Used** |
| `phpunit/phpunit` | Tests | 13.5.6, 25 December 2026 | PHP 8.4.1 | BSD-3-Clause | **Used in version 12.5**, which runs with PHP 8.3 |
| `laravel/pint` | Code style | 1.33.0, 15 December 2026 | PHP 8.3 | MIT | **Used** |
| `spatie/laravel-permission` | Roles in the database | 8.6.7, 24 December 2026 | PHP 8.3 | MIT | Not used: three fixed roles need no tables of their own |
| `spatie/laravel-activitylog` | Activity log | 5.1.9, 24 December 2026 | PHP 8.4 | MIT | Not used: needs a newer PHP; the admin project already had a log |
| `spatie/laravel-medialibrary` | Uploaded files | 11.25.3, 24 December 2026 | PHP 8.2 | MIT | Not used: one picture for each article is enough |
| `laravel/sanctum` | Login for apps and other websites | 4.5.0, 11 November 2026 | PHP 8.2 | MIT | Not used: pages and API have the same address, so the session is enough |
| `pestphp/pest` | Tests | 5.5.0, 21 December 2026 | PHP 8.4 | MIT | Not used: needs a newer PHP; the existing tests use PHPUnit |

**Security notices:** checked with `composer audit` and `npm audit` on 29 December 2026: no known problems after three updates, see [SECURITY_REPORT.md](SECURITY_REPORT.md).

The reasons for the larger choices are in [TECHNICAL_DECISIONS.md](TECHNICAL_DECISIONS.md). The sources of the wellness articles are stored with each article and shown below it.
