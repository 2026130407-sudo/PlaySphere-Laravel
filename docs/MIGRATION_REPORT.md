# Migration Report

**Date:** 29 December 2026.

## Final import in the owner's MySQL

| | |
|---|---|
| Source | `playsphere-20261228-190843.sql`, a new backup of the old database, made on 29 December 2026, 3:08 AM Malaysia time |
| Size and SHA-256 | 45,096 bytes, `3d1c1160896f0d0a693a8f3c43cf6e24c97f2fb7494d42da0ded65b39b0a1fac` |
| Backup compared with the old database | 19 tables, 221 rows, 818 values: no difference |
| Created | `playsphere_laravel` with 32 tables and 34 foreign keys, `playsphere_laravel_test`, user `playsphere_app` |
| Copied | 2 accounts with 7 characters, 7 opened games, 9 saved game entries and 5 rewards |
| Compared with the old database afterwards | 278 values: no difference. XP and points equal the sum of the rewards |
| Rights of `playsphere_app` | Only the two new databases; five attempts to read others were refused |
| Old database before and after | Identical |
| Not copied on purpose | Old logins, counters of requests, list of old migrations |

## Earlier test import

Made in temporary MySQL servers with the older backup of 28 December 2026, 08:28:24 (UTC), from the ZIP file of the website.

| Table | Rows in the file | Rows copied |
|---|---|---|
| `users` | 2 | 2 |
| `user_profiles` | 2 | 2 |
| `user_progress` | 2 | 2 |
| `avatar_selections` | 7 | 7 |
| `game_plays` | 6 | 6 |
| `game_completions` | 1 | 1 |
| `reward_transactions` | 5 | 5 |
| `user_achievements` | 0 | 0 |
| `mood_entries` | 2 | 2 |
| `activity_days` | 2 | 2 |
| `activity_log` | 3 | 3 |
| `user_game_saves` | 8 | 8 |
| `guest_imports` | 1 | 1 |
| Community tables | 0 | 0 |

### Checks of the test import

| Check | Result |
|---|---|
| Stored passwords are identical | 2 of 2 |
| Saved games are identical | 8 of 8 |
| Rewards are identical | 5 of 5 |
| XP and points equal the sum of the rewards | 2 of 2 accounts |
| Answers of the old server code and the new program for the same accounts | 283 values compared. Only additions differ: "Member since" and a success mark |
| Second import | Refused |
| Missing or wrong file | Refused, nothing saved |
| Trial run (`--dry-run`) | Nothing saved |
| Complete setup script on an empty MySQL server | Finished without an error, two runs |

## Limit

What happens on the old website after the final backup is not copied. Use only the new one.
