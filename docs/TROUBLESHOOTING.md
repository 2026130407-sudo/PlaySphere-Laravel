# Troubleshooting

## Setup and start

| Message or problem | What to do |
|---|---|
| "MySQL did not accept this" | Start MySQL in Laragon. Check the password of `root` |
| "PHP was not found" | Use the terminal of Laragon |
| "These PHP extensions are missing" | Laragon > PHP > Extensions: switch them on, open a new terminal |
| "The file .env exists already" | PlaySphere is set up. If the setup did not finish, see below |
| "is there already and has tables" | The same |
| "The backup file with the player accounts was not found" | Add `-PlayerBackup "path\file.sql"`, or `-WithoutPlayers` |
| "The styles of the admin side are missing" | `npm install`, then `npm run build` |
| "PlaySphere is already running" | It was started before. Open http://127.0.0.1:8001, or close the other window first |
| The page does not open | Is the window of `start-playsphere.bat` still open? |
| "500" or "Something went wrong" | Is MySQL started? The reason is in `storage\logs\laravel.log` |

## The setup stopped half way

The message above the red line says why. Repair that first. Then:

**If `.env` does not exist yet:** run the setup again.

**If `.env` exists:** the databases and the MySQL user are ready. Finish the remaining steps by hand. Each one can run again without harm:

```powershell
php artisan migrate
```

```powershell
php artisan db:seed
```

```powershell
php artisan players:import "D:\laragon\www\PlaySphere-Backups\player-database-20261228-082824.sql"
```

Leave out the last one if you want no old accounts. It saves everything or nothing, and refuses when there are players already.

**If `migrate` says that a table exists already,** the setup stopped inside a migration. Then the new database has to be made again. **This deletes everything in `playsphere_laravel`, so do it only if nobody has used it yet.** Otherwise make a backup and ask for help.

1. In HeidiSQL (Laragon > Database), delete only `playsphere_laravel`. Do not touch any other database.
2. Rename `.env` to `.env.old`.
3. Run the setup again.

## Admin side

| Message or problem | What to do |
|---|---|
| "Too many failed attempts" | Wait 15 minutes |
| Nobody knows the password of the Super Admin | On the computer itself: `php artisan admin:create-super` creates another one |
| 403 page | Your role may not open this page |
| 419 page | The page was open too long. Go back, reload, try again |
| PDF is empty | The filters show no articles |

## Player side

See [PLAYER_USER_MANUAL.md](PLAYER_USER_MANUAL.md), section 7.

| Problem | What to do |
|---|---|
| No email with the reset link | Without a mail account the link is written into `storage\logs\laravel.log`. See [MAIL_AND_CONTACT_GUIDE.md](MAIL_AND_CONTACT_GUIDE.md) |
| A game stays empty | It loads parts from the internet. Check the connection |
| A change is not visible in the browser | Press Ctrl + F5 once |
| The phone cannot open the website | The normal start answers only on this computer. Follow [REAL_DEVICE_TEST_CHECKLIST.md](REAL_DEVICE_TEST_CHECKLIST.md), section 1. Both devices need the same Wi-Fi, and Windows must allow PHP in **private** networks |

## Login with Google

| Message or problem | What to do |
|---|---|
| Is everything filled in? | `php artisan google:check` tests the settings. It shows no secret |
| "Access blocked" or error 403 at Google | The app is in the status **Testing**, and the address is not a test user. Google Cloud > Google Auth Platform > **Audience** > **Test users** > **Add users** |
| "redirect_uri_mismatch" | Open the website with `http://127.0.0.1:8001`, not with `localhost` or a network address |
| The button is not active | The settings are missing in `.env`, or `php artisan optimize:clear` is needed |

## Changes in `.env` or in the program are not visible

```powershell
php artisan optimize:clear
```

This clears only stored copies of settings and pages, never data.
