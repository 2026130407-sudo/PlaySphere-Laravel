# PlaySphere

**Relax. Play. Recharge.** A wellness and gaming website with an admin side, in one Laravel application. Made for the IMS566 group project.

![Home page](docs/screenshots/01-home.png)

- **Players:** 24 games with guides, accounts, XP and daily challenges, 40 characters, mood check-in, wellness articles, community and leaderboard
- **Administrators:** Game Management with upload, check, preview and publication of HTML5 games; articles with submission and approval, three roles, notifications, reports, PDF export and activity log; a read-only list of the players with their XP, points and rewards
- **One look:** both sides share the same design and one light or dark setting

A student project for a local computer. It has not had a professional security test.

## Start

You need PHP 8.3 or newer, MySQL 8, Composer 2 and Node.js 22. On Windows, [Laragon](https://laragon.org/) contains them.

1. Packages: `composer install`, `npm install`, `npm run build`
2. Database and settings: `powershell -ExecutionPolicy Bypass -File setup\setup-database.ps1`
   Without a backup of old accounts, add `-WithoutPlayers`.
3. Your administrator: `php artisan admin:create-super`
4. Start: `start-playsphere.bat`, then open http://127.0.0.1:8001 or http://127.0.0.1:8001/admin

More in [docs/INSTALLATION_GUIDE.md](docs/INSTALLATION_GUIDE.md).

## Technology

PHP 8.3, Laravel 13, MySQL 8 (36 tables), Blade, Bootstrap 5.3 on the admin side, the original HTML, CSS and JavaScript design on the player side, laravel-dompdf for PDF files, PHPUnit for tests.

| Player side | Admin side |
|---|---|
| ![Profile](docs/evidence/E05-profile-after-the-game.png) | ![Dashboard](docs/screenshots/52-dashboard-dark.png) |

**The covers of the 24 games** were made for this project; ten of them use free 3D models or map data. Sources and licences: [artwork credits](docs/ARTWORK_ATTRIBUTION.md).

![Covers of the 24 games](docs/screenshots/17-game-covers.webp)

## Tests

`php artisan test` runs 460 automatic tests on a temporary MySQL server, which it starts and deletes itself. Results: [testing report](docs/TESTING_REPORT.md), pictures: [evidence](docs/TESTING_EVIDENCE_INDEX.md).

## Good to know

- Emails are written into a log file until a mail account is set up. The contact form is a demonstration.
- Some games load parts from the internet.
- Login with Google, Facebook and Apple is programmed and needs your own provider settings. Google accepts the settings of the owner and its login page opens; a complete login with a real account is not confirmed yet. Facebook and Apple were tested with prepared answers only: [setup guide](docs/SOCIAL_LOGIN_SETUP_GUIDE.md).
- Uploaded and external games never give XP or points, and uploaded games run in a closed frame without internet: [Game Management](docs/GAME_MANAGEMENT_GUIDE.md).
- All limits: [limitations](docs/PROJECT_LIMITATIONS.md).

## Documents

| For | Read |
|---|---|
| **Start here** | [Overview](docs/PROJECT_OVERVIEW.md), [status](docs/IMPLEMENTATION_STATUS.md), [handover](docs/FINAL_HANDOVER.md), [limitations](docs/PROJECT_LIMITATIONS.md) |
| Installing | [Installation](docs/INSTALLATION_GUIDE.md), [database setup](docs/DATABASE_SETUP_GUIDE.md), [login with Google, Facebook and Apple](docs/SOCIAL_LOGIN_SETUP_GUIDE.md), [troubleshooting](docs/TROUBLESHOOTING.md), [backup and restore](docs/BACKUP_AND_RESTORE_GUIDE.md), [email and contact form](docs/MAIL_AND_CONTACT_GUIDE.md), [deployment](docs/DEPLOYMENT_GUIDE.md) |
| Using | [Player manual](docs/PLAYER_USER_MANUAL.md), [administrator manual](docs/ADMIN_USER_MANUAL.md), [moderator manual](docs/MODERATOR_USER_MANUAL.md), [Game Management](docs/GAME_MANAGEMENT_GUIDE.md) |
| IMS566 | [Requirements mapping](docs/IMS566_REQUIREMENTS_MAPPING.md), [report draft](docs/PROJECT_REPORT.md), [demonstration](docs/DEMONSTRATION_GUIDE.md), [presentation](docs/IMS566_PRESENTATION_GUIDE.md) |
| Program | [Architecture](docs/SYSTEM_ARCHITECTURE.md), [structure and addresses](docs/APPLICATION_STRUCTURE.md), [player features](docs/PLAYER_FEATURES.md), [admin features](docs/ADMIN_FEATURES.md), [article workflow](docs/ARTICLE_WORKFLOW.md), [game rewards](docs/GAME_REWARD_RULES.md) |
| Safety | [Login and rights](docs/AUTHENTICATION_AND_AUTHORIZATION.md), [role matrix](docs/ROLE_AND_PERMISSION_MATRIX.md), [security report](docs/SECURITY_REPORT.md), [packages](docs/PACKAGE_EVALUATION.md) |
| Database | [Design](docs/DATABASE_DESIGN.md), [ERD](docs/DATABASE_ERD.md), [ERD as one PDF](docs/database/erd/playsphere_erd_complete.pdf), [data dictionary](docs/DATA_DICTIONARY.md) |
| Quality | [Gap analysis](docs/GAP_ANALYSIS.md), [traceability matrix](docs/REQUIREMENT_TRACEABILITY_MATRIX.md), [testing plan](docs/TESTING_PLAN.md), [testing report](docs/TESTING_REPORT.md), [Phase 2](docs/PHASE_2_GAME_IMPROVEMENT_REPORT.md), [Phase 3](docs/PHASE_3_RESPONSIVE_AND_FINAL_POLISH_REPORT.md), [final verification](docs/PHASE_4_FINAL_PROJECT_VERIFICATION_REPORT.md), [device checklist](docs/REAL_DEVICE_TEST_CHECKLIST.md), [evidence](docs/TESTING_EVIDENCE_INDEX.md) |
| Background | [History](docs/PROJECT_HISTORY.md), [artwork credits and licences](docs/ARTWORK_ATTRIBUTION.md), [existing features](docs/EXISTING_FEATURES.md), [old database](docs/DATABASE_ANALYSIS.md), [mapping](docs/MIGRATION_MAPPING.md), [migration report](docs/MIGRATION_REPORT.md), [decisions](docs/TECHNICAL_DECISIONS.md), [references](docs/RESEARCH_REFERENCES.md), [inventory](docs/PROJECT_INVENTORY.md), [assets](docs/ASSET_INVENTORY.md), [tools](docs/TOOLS_AND_SKILLS_USAGE.md), [GitHub](docs/GITHUB_GUIDE.md) |
