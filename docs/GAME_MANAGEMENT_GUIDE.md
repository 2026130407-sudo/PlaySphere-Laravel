# Game Management Guide

Game Management is the part of the admin side where the games of PlaySphere are added, checked, previewed and published. It is not a second admin website: it uses the same login, roles, design and activity log.

![Overview of Game Management](screenshots/40-game-management.png)

## 1. Where it is

http://127.0.0.1:8001/admin/ > log in > **Game Management** in the menu.

| Tab | What it shows |
|---|---|
| Overview | Numbers from the database, newest games, newest activity, search |
| All games | Every game with search, filters, order and pages |
| Add new game | The form for a new game |
| Categories | Categories of the Game Library |
| Uploads and versions | Every ZIP file that was uploaded, with its result |
| Approved websites | Websites whose games may be shown (Super Admin) |
| Game activity | What administrators did with games |

## 2. Who may do what

| | Super Admin | Admin | Moderator |
|---|---|---|---|
| See games, versions and game activity | Yes | Yes | Yes |
| Add games, upload ZIP files, preview, save as draft | Yes | Yes | No |
| Edit games that are not published | Yes | Yes | No |
| Manage game categories | Yes | Yes | No |
| Publish, unpublish, archive, delete, restore | Yes | No | No |
| Edit published games, activate another version | Yes | No | No |
| Rewards, approved websites | Yes | No | No |

This follows the articles: an Admin prepares, a Super Admin decides what players see. The server checks it on every request.

## 3. Add a game

1. **Add new game**.
2. Choose where the game comes from:
   - **HTML5 ZIP file:** the game has its own files. PlaySphere stores them.
   - **External address:** the game stays on another, approved website.
   - **Built-in game:** the 24 games that came with PlaySphere. They are in the library already, so the form leads to their pages and makes no copy.
3. Fill in title, short description, instructions, category, difficulty, time in minutes and a cover (JPG, PNG or WebP, at least 400 × 240 pixels, best 960 × 576, at most 4 MB). Optional: full description, tags, a preview picture.
4. **Save game**. A new game is never published at once.

## 4. Upload a ZIP file

Choose the file or drop it on the field. A bar shows the upload. After that the server checks the file; only its answer decides whether the upload worked. If a ZIP file is refused, the game is kept with the status **Validation failed**, all reasons are listed, and you can upload a corrected file on the page of the game.

## 5. How the ZIP file must look

```text
my-game.zip
├── index.html        the start page, exactly this name
├── css/style.css
├── js/game.js
└── images/player.png
```

Everything may also be inside **one** folder, for example `my-game/index.html`. If there are several folders with an `index.html` and none at the top, PlaySphere does not guess and asks for a clear file.

The game must be complete: links inside it must be relative (`js/game.js`, not `/js/game.js`), and nothing is loaded from the internet. Put libraries and fonts into the ZIP file.

## 6. Limits

| Limit | Value |
|---|---|
| ZIP file | 50 MB |
| Unpacked | 200 MB |
| Files | 2,000 |
| Folders inside each other | 10 |
| Length of a path | 200 characters |
| Unpacked compared with packed | 100 times (from 5 MB on), against "ZIP bombs" |

They are in `config/games.php`. `php.ini` may allow less (`upload_max_filesize`, `post_max_size`); then the form shows the smaller number.

## 7. What is checked

- It is a real, complete ZIP file without a password; nothing stands before or behind it.
- Every name: no `..`, no absolute path, no drive letter, no `\`, no null byte or control character, no hidden file such as `.env` or `.htaccess`, no name that Windows reserves, no name twice (capitals do not make a difference).
- No links and no special files.
- Only known types: pages, scripts, styles, pictures, sound, video, fonts, data of game engines. PHP and other server programs, programs for Windows, Linux and macOS, and archives inside the archive are refused, also with a second ending such as `a.php.png`.
- The content: pictures must be pictures, no hidden programs, no PHP code. The size and checksum of each file must be right.

The files are unpacked into a temporary folder first and moved only when all of them are correct. A refused or interrupted upload leaves no files behind.

These checks find known dangers. They cannot prove that a game is good or harmless, so every game also runs in a closed frame (part 16) and should be previewed.

## 8. Preview

**Preview game** starts the real game in the closed frame. It gives no XP, points or progress, and it does not publish anything. Below the frame: **Publish game** (Super Admin), **Save as draft**, **Restart preview**, **Cancel**.

![Preview of an uploaded game](screenshots/42-game-preview.png)

A preview address ends after two hours. Built-in games start in the preview without saved games; for players nothing is different.

## 9. Publish

**Publish game** on the page of the game or under the preview, only for a Super Admin. It is refused if there is no checked version, if files are missing, or if the website of an external game is not approved or was not confirmed in the preview.

| Status | Meaning | Visible to players |
|---|---|---|
| Draft | Work in progress | No |
| Validating | The ZIP file is being checked | No |
| Validation failed | The ZIP file was refused | No |
| Ready for preview | Checked, not yet published | No |
| **Published** | In the Game Library | **Yes** |
| Unpublished | Taken out, can come back | No |
| Archived | Put away; cannot be edited until it is restored | No |

## 10. What players see

A published game appears in the Game Library by itself, with cover, title, description, category, difficulty, time and "Earns rewards" or "No rewards". Search also finds tags. If a game was taken out, an old link says that it is not available right now.

![Uploaded game in the Game Library](screenshots/43-game-library-uploaded.png)

## 11. External games

1. A Super Admin adds the website under **Approved websites**, for example `play.example.com`. Only this exact name counts, not its subdomains.
2. Add the game with its `https://` address on this website. Addresses with another port, a login, an IP number or a name inside your own network are refused.
3. Open the preview. **PlaySphere cannot find out by itself whether the website allows to be shown in a frame**, and it never asks the website from the server. Look whether the game is there, then confirm it and publish.

If the frame stays empty, the website forbids it. PlaySphere does not go around that rule. If a website is switched off, all its games leave the library at once. Ask the owner of the game for permission before you show it.

## 12. The 24 built-in games

They were connected, not copied: code, files in `public/arcade`, history and rewards are the same as before. You can change title, texts, category, difficulty, time, cover, rewards and status. You cannot delete them or replace their files. An unpublished built-in game leaves the library and gives no rewards, but its file can still be opened by somebody who knows its direct address under `/arcade`.

## 13. Edit, and versions

**Edit** changes the texts and pictures. Changes to a published game are visible at once.

**Versions** on the page of an uploaded game shows every ZIP file with number, date, person, size and result. A new ZIP file becomes a new version; earlier files are never changed. For a published game, players keep the old version until a Super Admin chooses **Activate**. The same button goes back to an earlier version. **Delete files** frees space, but never for the active version.

![Page of an uploaded game](screenshots/41-game-page.png)

## 14. Unpublish, archive, delete

- **Unpublish:** the game leaves the library. Somebody who is playing loses the connection to its files.
- **Archive:** for games that are not needed any more. **Restore** brings them back as "Unpublished".
- **Delete:** only for added games that are not published. The game goes to the deleted games (All games > Status > Deleted) and can be restored. Its files, versions and the history of the players stay.

Nothing here deletes XP, points, completed games or achievements. The database itself refuses to remove a game that has been played.

## 15. XP and points

Only games whose results PlaySphere can check may give rewards: 23 of the built-in games. For them a Super Admin can switch rewards off or set 1 to 500 XP and 0 to 500 points; without a change it is 150 XP and 75 points. "Once per game and day" and "at most 6 rewarded games a day" are the same for all games and cannot be changed per game.

**Snaker.io never gives rewards**, because it has no end. **Uploaded and external games never give rewards** either: their code comes from outside, so a message "I have won" proves nothing. The program and a rule in the database refuse it. To make such a game rewarding, a developer would have to write a real check on the server.

## 16. Security: how uploaded games are closed off

| Protection | How |
|---|---|
| No access to login, cookies, saved data or pages of PlaySphere | Sandbox with `allow-scripts` only, set in the frame **and** in the answer of the server. The game has no origin (`null`) |
| No rewards by trick | Messages from the frame are used only to show "started" or "problem" |
| No internet, no other files | Content Security Policy that allows only the folder of this one version |
| No pop-ups, forms, downloads, camera, microphone, location, full screen | Sandbox and Permissions Policy |
| Files are not public | They are in `storage/app/private/games` and are sent only with a signed address that ends after 12 hours and stops at once when the game is unpublished |
| No programs run on the server | Files are only read and sent, never executed |

**What this means for a game:** it has no lasting storage. High scores last until it is closed. `eval` is not allowed. Never add `allow-same-origin` to make a game work: together with its scripts it could then act as the logged-in person.

**What is left:** the game runs on the same address as PlaySphere, separated by the browser and not by a second domain. For a public website use an own domain for the files of the games. A game can still use much computing power or show something misleading in its own frame, and the browser rules do not cover every technical way out (for example WebRTC). Publish only games from people you trust.

## 17. If something does not work

| Problem | What to do |
|---|---|
| "There is no index.html" | Name the start page `index.html` and put it at the top |
| "It is not clear which page starts the game" | Put only one game into the ZIP file |
| A file type is refused | Remove files that the game does not need, for example source code and notes |
| The ZIP file is too large | Make pictures and sound smaller |
| The preview stays empty or reports a problem | Open the browser tools (F12) > Console. Often a file comes from the internet or the path starts with `/` |
| The game forgets its high score | Normal, see part 16 |
| **Publish game** is missing | Only a Super Admin sees it, and only when a checked version exists |
| Status "Validating" does not end | The upload was interrupted. After 30 minutes it becomes "Validation failed"; upload the file again |
| An external game is empty | The website forbids frames, or it is not reachable |

## 18. Backup

Database **and** files belong together: the table `games` alone cannot bring an uploaded game back.

| What | Where |
|---|---|
| Games, categories, versions, websites, log | Database `playsphere_laravel` |
| Files of uploaded games and their pictures | `storage\app\private\games` |

Make both at the same time, see [BACKUP_AND_RESTORE_GUIDE.md](BACKUP_AND_RESTORE_GUIDE.md). Uploaded games are not in the Git repository.

## 19. For developers

| Part | Where |
|---|---|
| Pages and steps | `app/Http/Controllers/Admin/Game*Controller.php`, `resources/views/admin/games` |
| Checking and unpacking | `app/Services/Games`: `ZipDirectory`, `PackagePath`, `PackageCheck`, `PackageStore` |
| Versions, status, rewards | `GameVersions`, `GameManager` |
| Closed frame | `GameFrame`, `resources/js/game-frame.js`, `routes/game-files.php` |
| Rights | `GamePolicy`, `RoleName` |
| Player side | `Catalogue`, `Player/GameController`, `public/js/games.js` |
| Tables | `games`, `game_categories`, `game_providers`, `game_versions`, see [DATA_DICTIONARY.md](DATA_DICTIONARY.md) |
| Another folder for the files | `GAME_STORAGE_PATH` in `.env` |

## 20. Tests

`GameTest`, `GamePackageTest` and `GameLibraryTest`. Results, also of the tests in the browser: [TESTING_REPORT.md](TESTING_REPORT.md).
