# Project Limitations

## Needs a decision or an account of the group

| Limitation | Effect | What is needed |
|---|---|---|
| No mail account | Reset links are only written into `storage\logs\laravel.log` | [MAIL_AND_CONTACT_GUIDE.md](MAIL_AND_CONTACT_GUIDE.md) |
| Login with Google, Facebook and Apple | Google is set up on the computer of the owner: Google accepts the settings and its login page opens. A complete login with a real account is not confirmed yet. Facebook and Apple have no settings, so their buttons are not active. Apple also needs a paid membership and a domain with https | [SOCIAL_LOGIN_SETUP_GUIDE.md](SOCIAL_LOGIN_SETUP_GUIDE.md) |
| Contact form is a demonstration | Messages are not stored or sent; the page says so | Decide who reads them and for how long |
| No licence chosen | Without one, nobody else may copy or change the code | [GITHUB_GUIDE.md](GITHUB_GUIDE.md) |

## Functions that do not exist

- Administrators cannot hide a post or block a player from the admin side. In the database, `users.is_active = 0` blocks an account.
- Players cannot delete their account or download their data.
- Players do not confirm their email address, and there is no second factor.
- Challenges, badges and characters cannot be managed on the admin side.
- A Super Admin may approve an own article, because a group may have only one. The history shows it.

## Games

- Ten games load parts from the internet: Bingo, Cyber-Recon, Lantern Fist, Last Delivery, Ping Pong 3D, Snaker.io, Star Circuit, Tic-Tac-Toe, Till Town, World Flags Quiz. The fonts of the website do so too.
- Playing against another person in 8-Ball Pool, Connect Four, Ping Pong 3D and Tic-Tac-Toe uses outside services and was not tested.
- An experienced person can report a believable score without playing. The gain is limited, see [GAME_REWARD_RULES.md](GAME_REWARD_RULES.md).
- All 23 games with rewards were won by scripts in Chrome. Whether they are easy or hard for people was not tested.
- Some games can be won in under 8 seconds. Such a win is not rewarded; the page says so.
- Tables inside a game show made-up rivals and are labelled. The real leaderboard is on the Community page.

**Uploaded and external games** ([guide](GAME_MANAGEMENT_GUIDE.md)):

- They never give XP or points, because PlaySphere cannot check their results.
- Uploaded games have no internet, no lasting high scores and no `eval`. Some games do not work under these rules.
- They are separated from PlaySphere by the browser, not by a second domain.
- PlaySphere cannot find out by itself whether an external website allows frames.
- An unpublished built-in game leaves the library, but its file can still be opened with its direct address.
- The daily limits are the same for all games.

**Small repairs in the copies of 15 games.** The originals are unchanged; 9 games are identical.

| Repair | Games |
|---|---|
| Hash for scripts of other websites | 8-Ball Pool, Connect Four, Lantern Fist, Last Delivery, Ping Pong 3D, Star Circuit, Tic-Tac-Toe, Till Town |
| Names and messages of the other player are checked and shown as text | Bingo, Connect Four, Tic-Tac-Toe |
| No sideways scrolling at 320 pixels | Block Blast, Candy Crush, Connect Four |
| Notes of the developers, such as "no backend API", replaced by text for players | Block Blast, Clumsy Bird, Connect Four, Ping Pong 3D, Snake Rush, Snaker.io, Tic-Tac-Toe, World Flags Quiz |

The shared file `ps-bridge.js` adds the line about made-up rivals.

## Rights

- Some games carry names of known brands, for example Candy Crush and Pac-Man. For a student project on one computer this is usually no problem. Clear it before anything goes public.
- The footer names "PlaySphere Digital Wellness Ltd.", which is made up. It comes from the original website.
- The 18 videos belong to their creators and are only embedded from YouTube.

## Not tested

Real phones and tablets · other browsers than Chrome · screen readers · a public server · many visitors at once · a professional security test. Details: [TESTING_REPORT.md](TESTING_REPORT.md).

## Security

What is left is listed in [SECURITY_REPORT.md](SECURITY_REPORT.md). PlaySphere is a student project for one computer, not a certified product.
