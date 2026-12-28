# Implementation Status

**29 December 2026.** Every requirement with file, test and result: [REQUIREMENT_TRACEABILITY_MATRIX.md](REQUIREMENT_TRACEABILITY_MATRIX.md). What was missing and how it was closed: [GAP_ANALYSIS.md](GAP_ANALYSIS.md).

| Area | State |
|---|---|
| Player side | Complete and tested, except the contact form (demonstration) and emails to a real mailbox (blocked) |
| Admin side | Complete and tested |
| Database, setup, import, backup | Complete and tested on temporary servers; not yet run in the owner's MySQL |
| Documents and evidence | Complete, except the parts only the group can write |
| GitHub | Prepared on this computer, nothing uploaded |

## Outstanding

| Point | Who |
|---|---|
| Approve and run the setup in the own MySQL, create the first Super Admin | Owner, [INSTALLATION_GUIDE.md](INSTALLATION_GUIDE.md) |
| Decide about GitHub and a licence | Owner, [GITHUB_GUIDE.md](GITHUB_GUIDE.md) |
| Mail account, target of the contact form | Owner, [MAIL_AND_CONTACT_GUIDE.md](MAIL_AND_CONTACT_GUIDE.md) |
| Team roles, contact information, reflection | Group, [PROJECT_REPORT.md](PROJECT_REPORT.md) |

## Risks

| Risk | What was done | What is left |
|---|---|---|
| Damage to old data | Backups, read-only sources, own database, limited MySQL user, summary and question before the setup | None known |
| Newer progress on the old website is missing | Setup accepts a newer backup. The log of the old website shows one use after the present backup: a saved game and a setting, no XP or points | Owner decides about a new backup |
| Games depend on other websites | Hash for scripts with a fixed version; list of the games | A game may fail without internet |
| Invented scores | Limits and log | Six rewards a day remain possible |
| Private data gets published | `.gitignore`, search for secrets, warnings in the guides | Old ZIP files must stay private |
