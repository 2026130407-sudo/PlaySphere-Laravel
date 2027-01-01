# Project Overview

**PlaySphere: Relax. Play. Recharge.** PlaySphere is a digital wellness platform: people relax with short games, and challenges, rewards and wellness articles give these breaks a healthy frame. Laravel runs the accounts, games, rewards and the administration behind it.

## Purpose

| | |
|---|---|
| **Aim** | Short, positive breaks that relieve stress and motivate, without endless playing |
| **For** | Students and working people who need a break, and the team that looks after games and articles |

| Problem | What PlaySphere does |
|---|---|
| Many websites for breaks have no healthy limit | At most one reward a day for each game and six in all, so there is no gain in playing for hours |
| Progress is lost or can be invented in the browser | An account keeps it, and the server decides about XP and points |
| Advice about stress and sleep is often without sources | Every article names its sources and is published only after approval |
| Games, players and articles were looked after by hand in files | One admin side with roles, an approval process, search, reports and a log |

## Two sides, one application


| Side | Address | For |
|---|---|---|
| Player side | `http://127.0.0.1:8001` | Everyone. Guests can play; an account keeps the progress |
| Admin side | `http://127.0.0.1:8001/admin` | Administrators who manage games, articles, reports and accounts and look up players |

It was made for the IMS566 group project from two earlier projects: the PlaySphere website (plain PHP) and PlaySphere Admin (Laravel). Both stay as they were.

## Roles

| Role | May do |
|---|---|
| Guest | Play, read articles; progress stays in the browser |
| Player | Keep progress, earn rewards, choose a character, take part in the community |
| Moderator | Read articles and reports |
| Admin | Write and submit articles, prepare games, look up players |
| Super Admin | Everything: approve articles, publish games, manage administrators |

## What it offers

- 24 browser games, a guide for each game and 18 video tutorials
- Accounts with XP, points, levels, achievements, five daily challenges and a Rewards Vault
- 40 characters with the Avatar Studio and an Immersive Mode
- Mood check-in, activity history and wellness articles with sources
- Community posts, comments, likes and a leaderboard
- An admin side with three roles: Game Management, articles with approval, a read-only list of players, notifications, reports, PDF export and an activity log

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
