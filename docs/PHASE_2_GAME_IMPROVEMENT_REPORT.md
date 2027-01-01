# Phase 2: Game Improvement Report

**Date:** 2 January 2027. **Starting point:** commit `62c30db` on `main`.

Made with AI assistance. All games were played by scripts with real key, mouse and touch events in Google Chrome, not by a person.

## 1. Summary

- All 24 games were reviewed in their code. None was removed or replaced, and no artwork was deleted.
- **14 games were improved.** Nine needed no change, and Block Blast had already been repaired.
- **Every game with a win can be won.** The four games without a confirmed win (Clatter Street, Till Town, Last Delivery, Lantern Fist) now have one each, with the reward booked.
- All 14 improved games are installed, were checked on the real website and are on GitHub.
- XP and point rules, the database and the Snaker.io rule (no reward) are unchanged.

## 2. How the work was done

1. **Backup:** `D:\laragon\www\PlaySphere-Backups\playsphere-games-before-phase2_20270102-000915.zip` holds all game files before this phase.
2. Each change was written in an isolated copy and compared with the original.
3. Wins and rewards were tested in that copy, with its own temporary MySQL server and made-up accounts. The real player database was not used for tests.
4. After that the file was installed, checked on the real website as a visitor, and committed.

How the reward works, unchanged: a game reports a win to the website, and the server decides. It allows each game once a day, at most six rewards a day, and refuses wins after less than eight seconds or with an impossible score.

## 3. Priority list

| Priority | Game | Problem |
|---|---|---|
| High | Liquid Sort | Puzzles were dealt almost solved: level 1 took 2 moves in the middle of 25 deals, some took none |
| High | 8-Ball Pool | The game froze when the bot hit no ball; a player who hit nothing got free extra shots |
| High | Clumsy Bird, Bull Rush, Snake Rush, 8-Ball Pool | Speed depended on the screen: half speed at 30 Hz, more than double at 144 Hz |
| High | Last Delivery | Rows of obstacles could follow each other faster than a jump takes; never finished in tests |
| Medium | Pac-Man | Pac-Man and a ghost could pass through each other; figures jumped from tile to tile; no swipe |
| Medium | Candy Crush | No help when no swap was possible; an old animation could write into a new board |
| Medium | Sudoku | Browser windows interrupted the game; the third mistake replaced the puzzle at once |
| Low | 2048, Ping Pong 3D, World Flags Quiz, Match It Up, Snaker.io | Small faults, see section 5 |

## 4. Inventory of all 24 games

| Game | Original condition | Status | Win |
|---|---|---|---|
| 2048 | Good; Space deleted a running game at once | COMPLETED | Now, 20,712 points |
| 8-Ball Pool | Could freeze; speed depended on the screen | COMPLETED | Now, after 27 shots |
| Bingo | Good | NO CHANGE REQUIRED | Audit of 1 January |
| Block Blast | Repaired before this phase (`62c30db`) | NO CHANGE REQUIRED | After its repair |
| Bull Rush | Speed depended on the screen | COMPLETED | Now, 1,501 points |
| Candy Crush | Could run out of swaps | COMPLETED | Now |
| Clatter Street | Good; win was not confirmed | NO CHANGE REQUIRED | Now, first confirmed win |
| Clumsy Bird | Speed depended on the screen | COMPLETED | Now, 26 points |
| Connect Four | Good | NO CHANGE REQUIRED | Audit of 1 January |
| Cyber-Recon | Good | NO CHANGE REQUIRED | Audit of 1 January |
| Feather Rally | Good | NO CHANGE REQUIRED | Audit of 1 January |
| Lantern Fist | Good; win was not confirmed | NO CHANGE REQUIRED | Now, first confirmed win in this phase |
| Last Delivery | Unfair last part; never finished in tests | COMPLETED | Now, first confirmed win |
| Liquid Sort | Puzzles almost solved at the start | COMPLETED | Now |
| Match It Up | Small fault after a quick restart | COMPLETED | Now |
| Pac-Man | Passing through ghosts; jumping movement | COMPLETED | Now, 2,820 points |
| Ping Pong 3D | No keyboard for the paddle | COMPLETED | Now, 11 : 3 |
| Snake Rush | Speed depended on the screen | COMPLETED | Now, 590 points |
| Snaker.io | Endless game without a win, by design | COMPLETED | None, and no reward, by design |
| Star Circuit | Good | NO CHANGE REQUIRED | Audit of 1 January |
| Sudoku | Interrupted by browser windows | COMPLETED | Now |
| Tic-Tac-Toe | Good | NO CHANGE REQUIRED | Audit of 1 January |
| Till Town | Good; win was not confirmed | NO CHANGE REQUIRED | Now, first confirmed win |
| World Flags Quiz | Skip after an answer changed the question twice | COMPLETED | Now, 26 points |

All 24 games have a title, a goal and controls above the game window, and Restart, Fullscreen and "Game Library" buttons from the website.

## 5. Improvements

All files are in `public/arcade`.

| File | Improvement |
|---|---|
| `clumsy-bird.html`, `bull-rush.html`, `snake.html` | Same speed on every screen. New Pause button (or P), also when the page is left. A key pressed within 0.7 seconds after a crash no longer skips the result. |
| `ball-pool.html` | Every shot ends the turn or keeps it, also one that hits nothing. Same speed on every screen. The bot no longer puts the cue ball on top of another ball. |
| `last-delivery.html` | Rows keep a distance that fits the speed, and all three lanes are never blocked twice in a row. Jump and slide answer at once. Holes now move with the roof, and a laundry line is as wide as the lane it blocks. Houses at the side pass by. Pause added; "Run it again" starts directly; Enter or Space starts. |
| `pac-man.html` | No passing through ghosts. Smooth movement. Swipe on the maze. Visible pause, which also stays on after losing a life. Cherries no longer depend on the screen. |
| `candy-crush.html` | The candies are mixed when no swap is possible. A restart during an animation is safe. |
| `liquid-sort.html` | Tubes are dealt fully mixed and can always be solved. The hint looks ahead and leads to the solution. |
| `sudoku.html` | Short notes instead of browser windows. After three mistakes a result card appears, and the player starts the next puzzle. Arrow keys work without a click first. |
| `2048.html` | Space has to be pressed twice to throw away a running game. |
| `ping-pong.html` | Arrow keys or W A S D also move the paddle. A fast ball cannot jump over a paddle on a slow device. |
| `world-flags-quiz.html` | Skip or New Run after an answer changes the question once, not twice. |
| `match-it-up.html` | A restart while two cards turn back no longer affects the new game. |
| `snaker-io.html` | A key let go outside the page no longer keeps steering. |
| `public/js/games.js` | New version marker, so browsers fetch the new game files, including the repaired Block Blast. |

## 6. Games without a confirmed win

The fifth game beside the four below is **Snaker.io**: it is endless and has no win and no reward on purpose.

| Game | Can it be won? | Finding |
|---|---|---|
| Clatter Street | Yes | Calculated: with one action every 2.5 seconds, level 1 was cleared in 20 of 20 shifts. Then really played and won. The earlier script had not understood the kitchen. Game unchanged. |
| Last Delivery | Hardly before, yes now | The fault was in the game, see section 5. |
| Lantern Fist | Yes | Calculated at normal strength: simple blocking and sweeping won 85 % of 40 fights, pressing buttons at random won none. A plan is needed, which fits the game. Game unchanged. Then really played and won with that plan, on the setting Easy. The earlier script only pressed buttons at random; it reached one round each. |
| Till Town | Yes | One day lasts six minutes. Really played for a full day at the till: 17 customers, $70.70 sales, $19.50 rent, **$51.20 profit**. Game unchanged. |

## 7. Old and new compared

The same input was given to both versions on a simulated screen.

| Test | 30 Hz old → new | 60 Hz old → new | 144 Hz old → new |
|---|---|---|---|
| Snake Rush: cells in 0.9 s | 3 → 6 | 6 → 6 | 14 → 6 |
| Bull Rush: points in 0.9 s | 29 → 58 | 59 → 59 | crashed already → 59 |
| 8-Ball Pool: way of the ball in 0.4 s | 84 → 144 | 148 → 148 | not comparable, hit the edge → 148 |

| Test | Old | New |
|---|---|---|
| 8-Ball Pool: bot hits no ball | Turn never ends | Player's turn |
| Key 0.1 s after a crash (three games) | Starts again at once | Result stays |
| Pac-Man: swapping places with a ghost, 60 tries | 0 caught | 60 caught |
| Candy Crush: board without a possible swap | Stuck | Mixed, swap possible |
| Liquid Sort: moves for level 1 | 0 to 4 | 8 to 12 |
| Sudoku: browser windows | 5 places | None |

## 8. Rewards

| Test | Result |
|---|---|
| Win with a made-up account | 150 XP and 75 points for every game marked "Now" |
| Snaker.io | Still no reward; that rule was not touched |
| Last Delivery reported its win twice | One reward |
| Win after less than 8 seconds | Refused with a clear message |
| Liquid Sort won four times on one day with one account: first win, next level, after a restart, and after leaving and coming back | 150 XP, 75 points and one entry in the history, all four times. The page says "already earned today" |
| Automatic tests of rewards, catalogue and library | 38 of 38 passed |

## 9. Real website after the installation

Done as a visitor without an account, so that no player data is touched.

| Check | Result |
|---|---|
| Each of the 14 games after its installation: new file delivered, game starts, new function answers | 14 of 14 |
| All 24 games open without errors | 24 of 24 |
| Database before and after: tables, columns, indexes, relations | Identical |
| Database before and after: number of rows | Identical, except 16 new visitor sessions from these page views |

## 10. Screen sizes

Checked inside the website's game window at 360, 390, 768, 1024, 1366 and 1920 pixels: **84 views, no remarks.** Looked for sideways scrolling, buttons or boards outside the window, and new buttons on top of others. The check was proven first with a fault placed on purpose, which it found at all six sizes.

This was a browser with a changed window size, not a real phone.

## 11. Remaining limitations

- On small phones the writing inside the pictures of Clumsy Bird, Bull Rush and Snake Rush is very small. The same information stands below the game in normal size.
- Scripts are not people. Whether a game is fun or too hard should be judged by a few real players.
- Ten games load parts from the internet and do not work completely without it.
- Online play between two people was not tested.
- Pause exists in all fast games except Cyber-Recon, Ping Pong 3D and Snaker.io.
- Not tested on a real phone, and not with Firefox or Safari.

## 12. Git commits

One commit for each game, all on `main`:

| Commit | Content |
|---|---|
| `a8f6a72` | Clumsy Bird: same speed on every screen, add pause |
| `4fb7c46` | Bull Rush: same speed on every screen, add pause |
| `da6d906` | Snake Rush: same speed on every screen, add pause |
| `190f732` | 8-Ball Pool: end every turn correctly, same speed on every screen |
| `7ec022c` | Last Delivery: fair obstacles, moving scenery, add pause |
| `4f5e65a` | Pac-Man: no passing through ghosts, smooth movement, swipe |
| `635ebcc` | Candy Crush: mix the candies when no swap is possible |
| `8001ddb` | Liquid Sort: deal mixed tubes and give useful hints |
| `f7a562a` | Sudoku: show notes in the game instead of browser windows |
| `ec9c406` | 2048: ask before Space throws away a running game |
| `73e2e4f` | Ping Pong 3D: move the paddle with the keyboard |
| `0b0d854` | World Flags Quiz: Skip changes the question only once |
| `1b677e8` | Match It Up: a quick restart no longer disturbs the new game |
| `c2618ad` | Snaker.io: stop steering when the page loses the keyboard |

This report follows in a commit of its own.
