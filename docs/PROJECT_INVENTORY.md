# Project Inventory

## Sources

| Source | Content | Treated as |
|---|---|---|
| `playspheree (2).zip` | PlaySphere website: 9 pages, 24 games, plain PHP server, 19 database tables | Read only |
| `playsphere-admin.zip` | PlaySphere Admin: Laravel 13, 8 tables of its own | Read only |
| `ScriptPresent.docx` | Project prompt with all requirements | Read only |
| `D:\IMS566-docs` | Earlier analysis and admin documents | Read only |

## This project

| Folder | Content |
|---|---|
| `app/Http/Controllers/Player`, `app/Services/Player` | Everything the player side does |
| `app/Http/Controllers/Admin`, `app/Services` | Everything the admin side does |
| `app/Policies`, `app/Enums` | Who may do what in the admin side |
| `config/playsphere.php`, `config/game_saves.php` | Rules for rewards, heroes, names and saved games |
| `database/migrations` | 15 migrations that create 32 tables |
| `database/seeders`, `database/data` | Games, heroes, challenges, achievements, badges, roles and nine articles |
| `resources/views/player`, `resources/views/admin` | Pages |
| `public/js`, `public/css` | Scripts and styles of the player side |
| `public/arcade` | The 24 games |
| `public/assets`, `resources/artwork-archive` | Pictures, see [ASSET_INVENTORY.md](ASSET_INVENTORY.md) |
| `routes` | `player.php` and `admin.php` with every address; `apple.php` for the answer of Apple |
| `setup`, `start-playsphere.bat` | Setup and start on Windows |
| `tests` | Automatic tests |
| `docs` | These documents |

Size on 29 December 2026: 106 files with about 6,200 lines in `app`, 65 views, 105 routes, and 299 tests in about 4,500 lines.
