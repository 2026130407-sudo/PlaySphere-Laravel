# Implementation Status

**29 December 2026.** Every requirement with file, test and result: [REQUIREMENT_TRACEABILITY_MATRIX.md](REQUIREMENT_TRACEABILITY_MATRIX.md). What was missing and how it was closed: [GAP_ANALYSIS.md](GAP_ANALYSIS.md).

| Area | State |
|---|---|
| Player side | Complete and tested, except the contact form (demonstration) and emails to a real mailbox (blocked) |
| Admin side | Complete and tested |
| Database, setup, import, backup | Complete and tested. Set up in the owner's MySQL on 29 December 2026: [MIGRATION_REPORT.md](MIGRATION_REPORT.md) |
| Documents and evidence | Complete, except the parts only the group can write |
| GitHub | In a private repository: [GITHUB_GUIDE.md](GITHUB_GUIDE.md) |

## Outstanding

| Point | Who |
|---|---|
| Log in once with the second old player account | Its owner |
| Access to the repository for lecturer and group; licence | Owner, [GITHUB_GUIDE.md](GITHUB_GUIDE.md) |
| Mail account, target of the contact form | Owner, [MAIL_AND_CONTACT_GUIDE.md](MAIL_AND_CONTACT_GUIDE.md) |
| Team roles, contact information, reflection | Group, [PROJECT_REPORT.md](PROJECT_REPORT.md) |

## Risks

| Risk | What was done | What is left |
|---|---|---|
| Damage to old data | Backups, read-only sources, own database, limited MySQL user, summary and question before the setup | None known |
| Newer progress on the old website is missing | A new backup was made just before the setup and imported completely | Use only the new website from now on |
| Games depend on other websites | Hash for scripts with a fixed version; list of the games | A game may fail without internet |
| Invented scores | Limits and log | Six rewards a day remain possible |
| Private data gets published | `.gitignore`, search for secrets, warnings in the guides | Old ZIP files must stay private |
