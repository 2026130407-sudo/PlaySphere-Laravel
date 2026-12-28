# Migration Report

**Date:** 29 December 2026. **Source:** database backup of 28 December 2026, 08:28:24 (UTC), taken from the ZIP file of the website.

**Important:** these runs were made in temporary MySQL servers for testing. Your own database `playsphere_laravel` is created when you run `setup\setup-database.ps1`.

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

## Checks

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

Accounts or progress created on the old website after 28 December 2026, 08:28 (UTC) are not in this backup. Make a newer one before the setup, see [INSTALLATION_GUIDE.md](INSTALLATION_GUIDE.md), step 4.
