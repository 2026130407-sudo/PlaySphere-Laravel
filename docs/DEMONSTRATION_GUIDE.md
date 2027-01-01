# System Demonstration Guide

19 steps from the home page to the database, about 15 minutes. Every step was carried out on 29 December 2026 in a test installation. E numbers: [TESTING_EVIDENCE_INDEX.md](TESTING_EVIDENCE_INDEX.md).

## The day before

1. Run the setup and create sample administrators ([INSTALLATION_GUIDE.md](INSTALLATION_GUIDE.md)). Write the password on paper, not on a slide.
2. Register a second player and play two games, so that leaderboard and community are not empty. Use made-up names.
3. Prepare the text of a short article with **one source** (title and address).
4. Practise once completely. Keep the pictures in `docs/evidence` ready in case the computer fails.
5. Close other programs, and never show `.env`.

**Windows:** one normal Chrome window for player and Admin, one Incognito window for the Super Admin.

## The steps

| No. | Do this | Say this | Picture |
|---|---|---|---|
| 1 | Home page | Stress in study and work. PlaySphere offers short, rewarding breaks | E13 |
| 2 | Scroll; switch Dark and Light Mode | One design, two themes | |
| 3 | **Register** with a made-up name | Laravel checks the form and stores a bcrypt hash, never the password | E01, E02 |
| 4 | **Games** | 24 games with search and categories | E15 |
| 5 | Open **Liquid Sort**, solve level 1. **Take at least 8 seconds** | The game only reports a result | E04 |
| 6 | Point at "+150 XP and +75 PTS". Solve another level: no second reward | **Laravel** checks and pays once a day for each game. A win in under 8 seconds does not count | E04, T03 |
| 7 | **Profile** | All numbers come from MySQL | E05 |
| 8 | **Avatar Studio**: choose a character, **Save**, open Immersive Mode | 40 characters; the choice belongs to the account | E07 |
| 9 | Home, **Daily Challenges**: claim "Victory Lap" | The server looks into its own records first | E09, E10 |
| 10 | **Community**: write a post; show the leaderboard | Only own posts can be changed. Demo profiles are labelled and have no rank | E08, E11 |
| 11 | **Log out** | | |
| 12 | `/admin`: log in as Super Admin (Incognito) | Same application, second login, other table | E20 |
| 13 | Dashboard | Counted from the database | E28 |
| 14 | Normal window, as **Admin**: new article, save, edit | Create, read, update; delete goes into a bin | E22 to E26 |
| 15 | **Submit for review**. Show that Edit is gone | Draft → Pending | E27 |
| 16 | Super Admin: bell, **Review**, return with a comment. Admin: correct, submit again. Super Admin: approve. Player side: the article is there | Pending → Returned → Pending → Published, with history | E29 to E34 |
| 17 | Super Admin: **Administrators**. Log in as Moderator, open `/admin/reviews` | Three roles; the server answers 403 | E36, E38, E39 |
| 18 | **Activity Log & Reports** > **Reports**: filter, **Export report to PDF** | The PDF has the same filters | E35, E45 |
| 19 | ERD, then `routes`, `app/Services`, `php artisan test` | 36 tables, 45 foreign keys, 460 tests | E41 to E44, T01 |

**Only 10 minutes?** Leave out 2, 8, 13 and the second half of 17.

## If something goes wrong

| Problem | Do this |
|---|---|
| No internet | Use Liquid Sort, 2048, Match It Up!, Sudoku or Snake Rush: they do not need it. Fonts look plainer |
| "Too quick to count" | Solve the next level and take more time |
| "Too many failed attempts" | Use the other prepared account; the limit ends after 15 minutes |
| Page does not open | Is MySQL started, is the window of `start-playsphere.bat` open? |
| Nothing helps | Show the pictures and say so openly |

## Do not claim

- that emails are sent: the link is in the log file until a mail account exists
- that the contact form delivers messages
- that all games were won, that phones were tested, or that the system is certified secure
- that the demo profiles are players
