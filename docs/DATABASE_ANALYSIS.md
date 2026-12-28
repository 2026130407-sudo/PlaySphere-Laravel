# Database Analysis: Before and After

| | Player website | Admin project | This project |
|---|---|---|---|
| Database | `playsphere` | `playsphere_admin_dev` | `playsphere_laravel` |
| Tables | 19 | 8, plus Laravel's own | 32 |
| Made with | Own PHP script | Laravel migrations | Laravel migrations |

The two earlier databases are not used, changed or deleted by this project.

## What was good and stayed

- Rewards as a ledger with a unique reference for each player, so the same reward cannot be paid twice.
- Totals next to the ledger, for fast pages.
- Tickets for opened games.
- Separate tables for private profile data.
- History and log of articles that nobody can change.

## What was improved

| Before | Now |
|---|---|
| Games, challenges, achievements, heroes and badges existed only in program files | Tables `games`, `challenges`, `achievements`, `avatars`, `vault_items`, with foreign keys from the player's records |
| Articles for players in a script file, articles for administrators in another database | One table `articles` for both |
| The game of a reward was only part of a text | Column `reward_transactions.game` with a foreign key |
| Status of an account as a word | `is_active`, yes or no |
| Own tables for logins and request limits | Laravel's sessions and limits |

A test (`CatalogueTest`) compares the tables with the numbers that the pages show, so both sides cannot drift apart.
