# Backup and Restore Guide

A backup contains email addresses and mood entries. Keep it private: not on GitHub, not in the submission.

## What there is to save

| What | Where |
|---|---|
| Accounts, progress, articles, log | Database `playsphere_laravel` |
| Uploaded article pictures | `storage\app\private\article-images` |
| Uploaded games and their pictures | `storage\app\private\games` |
| Settings and passwords | `.env` |
| Program | The project folder or its Git repository |

## Make a backup

This only reads. It asks for the password of `root`:

```powershell
D:\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysqldump.exe -u root -p --single-transaction --result-file=D:\laragon\www\PlaySphere-Backups\playsphere-laravel.sql playsphere_laravel
```

An existing file with this name is overwritten, so put the date into the name. Then copy the two folders with the pictures and the games. Database and folders belong together: without its files, an uploaded game cannot be played.

Make one before an update, before a presentation, and before every change of the database.

## Look into a backup: restore into a new database

**Never restore into the database that is in use.** It would replace newer records with older ones. Make a new database and fill that:

```powershell
D:\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysql.exe -u root -p --execute="CREATE DATABASE playsphere_restore CHARACTER SET utf8mb4"
```

```powershell
D:\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysql.exe -u root -p --execute="source D:/laragon/www/PlaySphere-Backups/playsphere-laravel.sql" playsphere_restore
```

Look at it, for example with HeidiSQL: number of players, newest rewards, newest articles.

This way was tested on 29 December 2026 with test databases: all 32 tables and 34 foreign keys were identical afterwards.

## If the real database is lost or damaged

1. Stop PlaySphere.
2. Make a backup of what is still there, even if it is damaged.
3. Restore the last good backup into `playsphere_restore` and compare both.
4. PlaySphere accepts only the name `playsphere_laravel`. So the damaged database has to be replaced: delete it, create it again and load the good backup into it. **This cannot be undone.** Do it only when step 2 is done and somebody has checked the backup from step 3.
5. The MySQL user keeps its rights. Start PlaySphere and check a login, a profile and an article.

The restore was tried on temporary servers, not in the owner's MySQL.

## The backups that exist

`D:\laragon\www\PlaySphere-Backups` holds copies of both original ZIP files and the player database of 28 December 2026, 08:28 (UTC). Nothing in this project changes them.
