# System Demonstration Guide

22 steps from the home page to the database, about 15 minutes. The functions in these steps were checked again on 2 January 2027 in a test installation, see [Phase 4](PHASE_4_FINAL_PROJECT_VERIFICATION_REPORT.md). E numbers: [TESTING_EVIDENCE_INDEX.md](TESTING_EVIDENCE_INDEX.md).

## The day before

- [ ] Start MySQL in Laragon and PlaySphere with `start-playsphere.bat`. Open both addresses once.
- [ ] Have three administrators ready: Super Admin, Admin and Moderator ([INSTALLATION_GUIDE.md](INSTALLATION_GUIDE.md), sample administrators). Write the passwords on paper, not on a slide.
- [ ] Register a second player and play two games, so that leaderboard and community are not empty. Use made-up names.
- [ ] Prepare the text of a short article with **one source** (title and address).
- [ ] If you want to show the login with Google: sign in once with a real account before the presentation. Never try it for the first time in front of the class.
- [ ] Practise once completely. Keep the pictures in `docs/evidence` and the file `docs/database/erd/playsphere_erd_complete.pdf` ready in case the computer fails.
- [ ] Connect the computer to power and the projector, switch off updates and notifications, and close other programs. Never show `.env`.

**Windows:** one normal Chrome window for player and Admin, one Incognito window for the Super Admin.

## The steps

| No. | Topic | Do this | Say this | Picture |
|---|---|---|---|---|
| 1 | What and why | Home page | PlaySphere is a digital wellness platform. Stress in study and work: it offers short, rewarding breaks | E13 |
| 2 | How it helps | Scroll; open **About** | Casual games to relax, challenges to motivate, articles to learn. A daily limit for rewards keeps the breaks short | |
| 3 | Navigation | Open the menu; switch Dark and Light Mode; make the window narrow | One design, two themes, every screen size | E13 to E15 |
| 4 | Registration | **Register** with a made-up name | Laravel checks the form and stores a bcrypt hash, never the password | E01, E02 |
| 5 | Login | Log out and log in again. Show the button for Google | Five wrong passwords lock the login for 15 minutes | E03 |
| 6 | Play a game | **Games**: search and categories. Open **Liquid Sort**, solve level 1. **Take at least 8 seconds** | 24 games. The game only reports a result | E04, E15 |
| 7 | XP and PTS | Point at "+150 XP and +75 PTS". Solve another level: no second reward | **Laravel** checks and pays once a day for each game, at most six games a day | E04, T03 |
| 8 | Player Dashboard | **Profile** | Level, points and history come from MySQL | E05 |
| 9 | Avatar Studio | Choose a character, **Save**, open Immersive Mode | 40 characters; the choice belongs to the account | E07 |
| 10 | Challenges | Home, **Daily Challenges**: claim "Victory Lap" | The server looks into its own records first | E09, E10 |
| 11 | Rewards Vault | Profile > **Achievements**: show the vault | Badges cost points. They change nothing in the games, so nobody can buy an advantage | E12 |
| 12 | Community and Leaderboard | Write a post; show the leaderboard | Only own posts can be changed. Demo profiles are labelled and have no rank | E08, E11 |
| 13 | Play & Learn | Open one guide | A guide for every game, a video for 18 | |
| 14 | Wellness Articles | Open an article, show its sources | Published only after approval. Now we look at how it gets there | E34 |
| 15 | Laravel and Admin | `/admin`: log in as Super Admin (Incognito). Dashboard | Same application, second login, other table. Numbers are counted from the database | E20, E28 |
| 16 | CRUD | Normal window, as **Admin**: new article, save, edit | Create, read, update; delete goes into a bin | E22 to E26 |
| 17 | Approval | **Submit for review**. Super Admin: bell, **Review**, return with a comment. Admin: correct, submit again. Super Admin: approve. Player side: the article is there | Draft → Pending → Returned → Pending → Published, with person, time and comment | E27 to E34 |
| 18 | Users | Super Admin: **Users**, search the new player, **View details** | The same XP and points as on the player side. Nobody can change them here | |
| 19 | Game Management | Open a game; show its status and activity. Do not unpublish one | Uploaded games are checked, run in a closed frame and never give rewards | |
| 20 | Roles | Log in as Moderator, open `/admin/reviews` | Three roles; the server answers 403 | E38, E39 |
| 21 | PDF | **Activity Log & Reports** > **Reports**: filter, **Export report to PDF** | The PDF has the same filters | E35, E45 |
| 22 | Database and code | ERD, then `routes`, `app/Services`, `php artisan test` | 36 tables, 45 foreign keys, 460 tests | E41 to E44, T01 |

**Only 10 minutes?** Leave out 3, 9, 11, 13, 19 and 20. `php artisan test` needs a few minutes: run it before and show the result.

## Why Laravel, and how the database supports the games

Say this in your own words, about one minute:

> The games run in the browser, and a browser can be manipulated. That is why the browser does not decide about rewards. When a game is opened, Laravel creates a **ticket** in the table `game_plays`. When the game reports a win, Laravel checks: does the ticket belong to this player and this game, did it take at least eight seconds, is the score possible, was this game already rewarded today? Only then it writes the result into `game_completions` and the reward into `reward_transactions`. This table is a **ledger**: every XP and every point has one line. The balance in `user_progress` is changed in the same transaction, so both always match.
>
> Laravel also gives us the login with hashed passwords, protection against forged requests, checks of every form, roles for the administrators, migrations that build the database, and automatic tests.

| To show it in the code | File |
|---|---|
| Ticket and checks of a result | `app/Services/Player/GameRewards.php` |
| The only place that changes XP and points | `app/Services/Player/Progress.php` |
| Numbers: 150, 75, 6 a day, 8 seconds | `config/playsphere.php` |
| Steps of an article | `app/Services/ArticleWorkflow.php` |
| Rights of the roles | `app/Enums/RoleName.php` |

| To show it in the database | Why it matters |
|---|---|
| A unique key for player and reference in `reward_transactions` | The same reward cannot be booked twice, even with two requests at once |
| Foreign keys from results to `users` and `games` | No result without an existing player and game |
| `article_submission_histories` | Every step of the approval stays visible |

## If something goes wrong

| Problem | Do this |
|---|---|
| Page does not open | Is MySQL started in Laragon? Is the window of `start-playsphere.bat` open? |
| "Something went wrong" on every page | MySQL stopped. Start it again and reload |
| No internet | Use Liquid Sort, 2048, Match It Up!, Sudoku or Snake Rush: they do not need it. Fonts look plainer. Login with Google does not work |
| "Too quick to count" | Solve the next level and take more time |
| No reward | The game was rewarded today already, or six games were. Use the fresh account from step 4 |
| The keys do nothing | Click once into the game |
| "Too many failed attempts" | Use the other prepared account; the limit ends after 15 minutes |
| 419 page | The page was open too long. Go back, reload, try again |
| Admin pages without design | `npm run build` was not run on this computer. Show the pictures |
| Google shows an error | Use the normal login. See [SOCIAL_LOGIN_SETUP_GUIDE.md](SOCIAL_LOGIN_SETUP_GUIDE.md), Problems |
| Nothing helps | Show the pictures and say so openly |

More: [TROUBLESHOOTING.md](TROUBLESHOOTING.md).

## Do not claim

- that emails are sent: the link is in the log file until a mail account exists
- that the contact form delivers messages
- that the login with Google works, before you have signed in once with a real account
- that it was tested on real phones, before you have done the [checklist](REAL_DEVICE_TEST_CHECKLIST.md)
- that the system is certified secure, or that it treats stress or illness
- that the demo profiles are players
