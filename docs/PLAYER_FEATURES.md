# Player Side: Features

How to use them is in the [Player Manual](PLAYER_USER_MANUAL.md). This document says how they work and where they are in the program.

| Page | Address | What it does | Main files |
|---|---|---|---|
| Home Sanctuary | `/` | Introduction, featured games, daily challenges | `player/home.blade.php`, `public/js/main.js` |
| About, Contact Us | `/about` | Story, mission, contact form (demonstration only) | `player/about.blade.php` |
| Game Library | `/games` | The published games of Game Management with search and categories; opens a game in a frame | `public/js/games.js`, `catalog.js` |
| Play & Learn | `/learn` | A guide for each game, 18 videos, 6 marked "Coming Soon" | `public/js/learn.js` |
| Community, Leaderboard | `/community` | Posts, comments, likes; ranking by week, month, all time | `Community`, `Leaderboard` |
| Wellness Articles | `/articles` | Published articles with sources | `Player/ArticleController` |
| Personal Dashboard | `/profile` | Level, points, weekly recap, activity | `PlayerState`, `public/js/profile.js` |
| Wellness | `/profile#wellness` | Mood check-in, history, own goals | `DailyRewards` |
| Achievements, Rewards Vault | `/profile#achievements` | 6 achievements, 8 badges | `Progress` |
| Avatar Studio, Immersive Mode | `/profile#avatar` | 40 characters in 6 categories, glow, backdrop, full-size view | `AvatarChoice`, `studio.js`, `showcase.js` |
| Settings | `/profile#settings` | Notifications, privacy, appearance, account | `ProfileSettings` |

Files without a folder are in `app/Services/Player`.

## Games

| Rule | How it works |
|---|---|
| Opening | The server gives the player a ticket for this game |
| Winning | The game reports to `ps-bridge.js`, the page sends ticket and score to the server |
| Reward | The server checks ticket, time and score, then books **150 XP and 75 points**, once per game and day, for at most 6 games a day |
| Saved games | High scores and levels are stored in the account and come back in another browser |
| Keyboard | The game gets the keys as soon as it is open |

All numbers and checks: [GAME_REWARD_RULES.md](GAME_REWARD_RULES.md). Snaker.io has no end, so it gives no reward.

## Daily challenges

| Challenge | Task | XP |
|---|---|---|
| Morning Serenity Check-In | Log your mood | 100 |
| Victory Lap | Reach the goal of one game | 150 |
| Variety Player | Reach the goal of two different games | 200 |
| Hero Style Quest | Choose or change your character | 120 |
| Community Encourager | Write a post or like one of another player | 90 |

They start again at midnight, Malaysia time. The server looks into its own records before it pays.

## Achievements

Champion (level 5) · Game Master (10 games) · Guardian (5 challenges) · Speed Demon (1,000 XP) · Team Player (one post) · Sharpshooter (3 different games). The server unlocks them by itself.

## Leaderboard

Only registered players are ranked, by the XP they earned while logged in. Imported guest progress does not count. **Weekly** means the last 7 days, **Monthly** the last 30. Players can switch off their place in the settings. Demo profiles stand below the ranking under their own heading, without a rank.

## Guests

Guests can play, log moods and try everything in their own browser. After a login, **Settings > Account & Data > Add guest progress** shows a preview and adds it once. The server checks every record and works out the XP again.

## Themes and accessibility

Dark Mode and Soft Lavender Light Mode, or the setting of the device. Skip link, visible focus, names for all controls, a menu that keeps the keyboard inside while it is open, windows that close with Escape, and a switch for fewer animations.
