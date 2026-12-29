# Testing Plan

| Area | How | What |
|---|---|---|
| Player side | Automatic tests in `tests/Feature/Player` | Accounts, rewards, challenges, saved games, guest import, community, leaderboard, pages, import of old accounts |
| Admin side | Automatic tests in `tests/Feature/Admin` | Login, roles, articles, workflow, pictures, categories, notifications, reports, PDF, log, accounts, database |
| Same rules on both sides | `CatalogueTest` | Numbers and names in the pages equal those in the database |
| Old and new server | Comparison of the answers for the same accounts | Nothing was lost or changed |
| Browser | By hand and with scripts in a real browser | Journeys of guest, player and each administrator role; all games; widths 320, 375, 414, 768, 1024 and 1440 pixels |
| Accessibility | Scripts and keyboard | Names of controls, labels, contrast, keyboard focus |
| Speed | Number of database queries, page times | No query for each row of a list |
| Setup | Script on an empty MySQL server | First run, second run, limits of the MySQL user |

## Rules

- Tests start their own MySQL server in a temporary folder and delete it afterwards (`tests/TemporaryMysql.php`). They stop if the server is not a temporary one. This needs `mysqld` of MySQL 8; if it is not found, set `TEST_MYSQLD` to its path.
- SQLite is not used: it does not know the formula of the level, and the rules of MySQL would not be tested.
- Every test undoes its changes.
- A repaired fault gets a test where possible.

## Run

```powershell
php artisan test
```

One part only:

```powershell
php artisan test --filter=GameRewardTest
```
