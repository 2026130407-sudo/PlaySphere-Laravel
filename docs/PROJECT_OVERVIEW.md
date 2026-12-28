# Project Overview

**PlaySphere: Relax. Play. Recharge.** PlaySphere is a wellness and gaming website, now one Laravel application with two sides:

| Side | Address | For |
|---|---|---|
| Player side | `http://127.0.0.1:8001` | Everyone. Guests can play; an account keeps the progress |
| Admin side | `http://127.0.0.1:8001/admin` | Administrators who write, review and publish wellness articles |

It was made for the IMS566 group project from two earlier projects: the PlaySphere website (plain PHP) and PlaySphere Admin (Laravel). Both stay as they were.

## What it offers

- 24 browser games, a guide for each game and 18 video tutorials
- Accounts with XP, points, levels, achievements, five daily challenges and a Rewards Vault
- 40 characters with the Avatar Studio and an Immersive Mode
- Mood check-in, activity history and wellness articles with sources
- Community posts, comments, likes and a leaderboard
- An admin side with three roles, an approval process, notifications, reports, PDF export and an activity log

## Technology

| Part | Used |
|---|---|
| Server | PHP 8.3 or newer, Laravel 13 |
| Database | MySQL 8, one database for both sides |
| Player pages | Blade, the original CSS and JavaScript without a framework |
| Admin pages | Blade and Bootstrap 5.3, built with Vite |
| PDF | barryvdh/laravel-dompdf |

## State

A student project that runs on a local computer. It is not on the internet and has not had a professional security test. The current state is in [IMPLEMENTATION_STATUS.md](IMPLEMENTATION_STATUS.md), the limits are in [PROJECT_LIMITATIONS.md](PROJECT_LIMITATIONS.md), the open points in [FINAL_HANDOVER.md](FINAL_HANDOVER.md).
