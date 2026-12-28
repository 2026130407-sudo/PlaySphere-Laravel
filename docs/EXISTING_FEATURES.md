# Existing Features and What Became of Them

## Player side

| Feature of the old website | In this project |
|---|---|
| Home, Games, Play & Learn, About, Community, Profile, Article, Login, Register | Kept, same design and menu. Old addresses such as `/games.html` lead to the new ones |
| 24 games | Kept. In the copies of this project, small repairs were made for safety and narrow screens, see [PROJECT_LIMITATIONS.md](PROJECT_LIMITATIONS.md). The originals are unchanged |
| 18 tutorials, 6 "Coming Soon" | Kept. A video loads only after a click and gives no XP |
| Dark Mode and Soft Lavender Light Mode | Kept; the choice is saved in the account |
| 40 characters, Avatar Studio, Immersive Mode | Kept |
| XP, points, levels, challenges, achievements, Rewards Vault | Kept, same numbers |
| Mood check-in and activity history | Kept |
| Community posts, comments, likes | Kept; **new:** edit your own post |
| Leaderboard weekly, monthly, all time | Kept |
| 15 demo profiles and 8 sample posts | Kept and labelled as demo |
| Playing as a guest and importing the progress once | Kept |
| Contact form | Kept as a demo: it says that messages are not sent |
| Password change | Kept; **new:** reset with a link by email |
| Nine wellness articles in a script file | **Changed:** they are in the database, so administrators can edit them |

## Admin side

| Feature of PlaySphere Admin | In this project |
|---|---|
| Login, three roles, account management | Kept, now under `/admin` |
| Articles, sources, bin and restore, search, filters | Kept; **new:** a picture for each article |
| Submission, review, return, approval, history | Kept. **New:** an approved article appears on the player side |
| Categories, notifications, activity log | Kept |
| Four reports, PDF export | Kept |
| Dashboard | Kept; **new:** two charts and the number of players |

No feature was removed. Laravel's sample command and the plain PHP server code were replaced.
