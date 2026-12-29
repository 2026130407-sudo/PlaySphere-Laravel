# Game Reward Rules

Games run in the browser, so a result from there is only a claim. The server decides.

## Numbers

| Activity | XP | Points | How often |
|---|---|---|---|
| Finish a game's goal | 150 | 75 | Once per game and day, at most 6 games a day |
| Challenge: Morning Serenity Check-In | 100 | 0 | Once a day |
| Challenge: Victory Lap | 150 | 0 | Once a day |
| Challenge: Variety Player | 200 | 0 | Once a day |
| Challenge: Hero Style Quest | 120 | 0 | Once a day |
| Challenge: Community Encourager | 90 | 0 | Once a day |
| First mood check-in of the day | 50 | 0 | Once a day |
| First post of the day | 30 | 0 | Once a day |
| Badge in the Rewards Vault | 0 | costs 450 to 1,500 | Each badge once |
| Watching a tutorial, playing Snaker.io | 0 | 0 | Never |

A Super Admin can choose other amounts for a built-in game (1 to 500 XP, 0 to 500 points) or switch its rewards off. Uploaded and external games never give rewards, see [GAME_MANAGEMENT_GUIDE.md](GAME_MANAGEMENT_GUIDE.md).

1,000 XP are one level. XP is never spent. A new day starts at midnight in Malaysia.

## Checks for a game result

| Check | Result if it fails |
|---|---|
| The player opened this game and has its ticket | Refused and logged |
| At least 8 seconds have passed | Not counted, logged |
| The ticket is not older than 24 hours | The game has to be restarted |
| The score is possible for this game | Not counted, logged |
| This event was not reported before | Counted only once |
| 60 seconds since the last result of this game | Not counted |
| This game had no reward today | Recorded as completed, no new reward |
| Fewer than 6 rewarded games today | Recorded as completed, no new reward |

The lowest and highest possible score of each game are in the table `games`. Suspicious results are written to `storage/logs/rewards-DATE.log` with account number, game and score.

## Challenges

A challenge can only be claimed when the server's own records show that its task was done today.

## Guest progress

A guest's progress is in the browser and could have been edited. When it is added to an account, every record is checked and XP is worked out again. It counts for level and points, but never for the leaderboard. It works once per account.

## What cannot be prevented

Someone who knows the technology can still report a believable score without playing. The rules limit the gain to six rewards a day (900 XP and 450 points). Such results also complete the challenges Victory Lap and Variety Player, which adds up to 350 XP. Complete protection would mean running every game on the server.
