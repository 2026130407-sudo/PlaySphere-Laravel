# Package and Dependency Evaluation

Checked on 29 December 2026 with `composer show --latest`, `npm outdated`, `composer audit` and `npm audit`: **every direct package has its newest version for PHP 8.3, none is abandoned, no known security problem.**

## Needed to run

| Package | Version, date | Licence | Why |
|---|---|---|---|
| `laravel/framework` | 13.49.0, 22 December 2026 | MIT | Framework |
| `barryvdh/laravel-dompdf` | 3.1.2, 21 February 2026 | MIT; its part dompdf 3.1.6 LGPL-2.1 | PDF export without another program |
| `laravel/socialite` | 5.33.0 | MIT | Login of players with Google and Facebook, Laravel's own package |
| `socialiteproviders/apple` | 6.2.0 | MIT | Login with Apple, which Socialite does not contain; checks Apple's signature |
| `laravel/tinker` | 3.2.0, 11 November 2026 | MIT | Part of every Laravel project; not used by the pages |

## Needed for development only

| Package | Version | Why |
|---|---|---|
| `phpunit/phpunit` | 12.5.51 | Tests. Version 13 needs PHP 8.4 |
| `laravel/pint` | 1.33.0 | Code style |
| `mockery/mockery`, `nunomaduro/collision`, `fakerphp/faker`, `laravel/pail`, `laravel/pao` | newest | Come with Laravel's project template |
| `vite` 8, `laravel-vite-plugin` 3.1 | newest | Build the styles of the admin side |
| `bootstrap` 5.3.9, `bootstrap-icons` 1.13 | newest | Design of the admin side; built into `public/build` |

## Loaded from other websites by games

| What | Games | Protection |
|---|---|---|
| Three.js, PeerJS and similar, fixed versions | 8-Ball Pool, Connect Four, Lantern Fist, Last Delivery, Ping Pong 3D, Star Circuit, Tic-Tac-Toe, Till Town | Hash: a changed file is refused |
| Tailwind (`cdn.tailwindcss.com`) | Bingo, Cyber-Recon, Snaker.io, Tic-Tac-Toe, World Flags Quiz | None possible, because the file has no fixed version |
| Firebase | Tic-Tac-Toe, only for online play | None possible for these modules |
| Google Fonts | Player pages and games | Only styles and fonts |

## Not added

Packages for roles, activity log, uploads, API login and another test tool were looked at and not used. The reasons are in [RESEARCH_REFERENCES.md](RESEARCH_REFERENCES.md), part 2. Less foreign code means fewer updates and less to explain.

## Keep it up to date

```powershell
composer audit
```

```powershell
npm audit
```

Both change nothing. Update with `composer update` only after a backup, then run `php artisan test`. PHP 8.3 gets security fixes until 31 December 2027, Laravel 13 until 17 March 2028.
