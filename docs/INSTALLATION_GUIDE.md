# Installation Guide (Windows with Laragon)

## What you need

| Program | Version |
|---|---|
| PHP | 8.3 or newer, with pdo_mysql, mbstring, openssl, gd, exif, fileinfo, dom and curl |
| MySQL | 8.0 or newer. MariaDB does not work |
| Composer | 2 |
| Node.js with npm | 22, only for building the styles |

[Laragon](https://laragon.org/) contains these programs.

**Only on another computer:** open the terminal of Laragon in the project folder and install the packages. On the computer where the project was made, this is already done.

```powershell
composer install
```

```powershell
npm install
```

```powershell
npm run build
```

## The steps

All commands are run in the project folder, for example `D:\laragon\www\PlaySphere-Laravel`.

### 1. Start Laragon

Open Laragon from the Start menu.

### 2. Start MySQL

Choose **Start All**, or MySQL > Start. PlaySphere does not need Apache.

### 3. Check the connection

This looks at everything and **changes nothing**:

```powershell
powershell -ExecutionPolicy Bypass -File setup\setup-database.ps1 -CheckOnly
```

It asks for the password of the MySQL user `root`. In Laragon it is usually empty: press Enter.

### 4. Look at the summary

The check shows what the setup would do: the server, the new databases, the MySQL user, the file with the old accounts, and the list of your other databases under **Not touched**. Details: [DATABASE_SETUP_GUIDE.md](DATABASE_SETUP_GUIDE.md).

**Old accounts:** if the old website is used until the setup, make a new backup of it first. The command only reads the old database and writes one new file:

```powershell
php D:\laragon\www\playspheree\server\cli.php backup
```

It shows the path of the file. Add it to the next command: `-PlayerBackup "path\file.sql"`. Without this, the setup takes the newest file `player-database-*.sql` in `PlaySphere-Backups`. Never import such a file into the old database itself: it replaces the tables there.

### 5. Run the setup

This **creates databases, a MySQL user and the file `.env`**. It shows the summary again and starts only after you typed `yes`:

```powershell
powershell -ExecutionPolicy Bypass -File setup\setup-database.ps1
```

### 6. Create your Super Admin

```powershell
php artisan admin:create-super
```

Enter the command once and then only answer its questions. Nothing appears while you type the password; that is normal. If you type the command again while it asks for the name, it becomes the name: press Ctrl+C and start again.

It asks for name, email and password. No account is included in the project.

### 7. Start PlaySphere

Double-click `start-playsphere.bat`. Keep its window open.

### 8. Open the player side

http://127.0.0.1:8001

### 9. Open the admin side

http://127.0.0.1:8001/admin

### 10. Stop

Close the window of `start-playsphere.bat`. Then stop MySQL in Laragon. Nothing is lost.

### 11. If something does not work

See [TROUBLESHOOTING.md](TROUBLESHOOTING.md).

## Which commands change data

| Command | Effect |
|---|---|
| `setup-database.ps1 -CheckOnly` | Changes nothing |
| `php artisan migrate:status`, `php artisan route:list` | Change nothing |
| `php artisan test` | Uses only a temporary MySQL server, which is deleted afterwards |
| `setup-database.ps1` | Creates the database, a MySQL user and `.env` |
| `php artisan migrate` | Creates or changes tables |
| `php artisan db:seed` | Adds games, characters, roles and articles that are missing |
| `php artisan players:import` | Adds the old accounts, only if there are no players yet |
| `php artisan admin:create-super` | Adds an administrator |

## Sample administrators for a demonstration

Enter a password of your own at `SAMPLE_ADMIN_PASSWORD=` in `.env`, then run:

```powershell
php artisan db:seed --class=SampleAdminSeeder
```

This creates `superadmin@example.test`, `admin@example.test` and `moderator@example.test`, but only for roles that nobody has yet. If you already have your own Super Admin, no sample Super Admin is made. Block the sample accounts after the demonstration.
