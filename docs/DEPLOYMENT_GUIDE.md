# Deployment Guide

PlaySphere is **not** on the internet. This is a checklist for later; nothing here has been tried on a public server.

## Before

- Permission of everyone in the group, and a check of the rights to all pictures, games and videos.
- A privacy notice: accounts contain email addresses and mood entries. In Malaysia, look at the Personal Data Protection Act.
- A security check by an experienced person.

## Server

1. PHP 8.3 or newer, MySQL 8, HTTPS.
2. The address must lead to the folder `public`, never to the project folder.
3. Install: `composer install --no-dev --optimize-autoloader`, `npm ci`, `npm run build`.
4. The web server needs write access to `storage` and `bootstrap/cache` only.
5. In `php.ini`: `expose_php = Off`, so that answers do not name the PHP version.

## Settings in `.env`

| Setting | Value |
|---|---|
| `APP_ENV` | `production`. Commands that change the database then ask first |
| `APP_DEBUG` | `false` |
| `APP_URL` | the real address with `https://` |
| `APP_KEY` | a new one: `php artisan key:generate` |
| `SESSION_SECURE_COOKIE` | `true` |
| `LOG_LEVEL` | `warning` |
| `ADMIN_IDLE_MINUTES` | `30` or less |
| `SAMPLE_ADMIN_PASSWORD` | empty |
| `GOOGLE_...`, `FACEBOOK_...`, `APPLE_...` | callback addresses with the real domain, see [SOCIAL_LOGIN_SETUP_GUIDE.md](SOCIAL_LOGIN_SETUP_GUIDE.md) |
| `MAIL_...` | a real mail account, needed for password reset |

Afterwards: `php artisan migrate --force`, `php artisan db:seed --force`, `php artisan admin:create-super`, `php artisan optimize`. Do not leave out the last one: it prepares all pages. Without it, two processes on Windows can try to prepare the same page at once, and one visitor gets an error 500.

Decide whether demo profiles stay: `DEMO_ON` in `public/js/demo.js`.

## Backups

Make one before every update: [BACKUP_AND_RESTORE_GUIDE.md](BACKUP_AND_RESTORE_GUIDE.md).
