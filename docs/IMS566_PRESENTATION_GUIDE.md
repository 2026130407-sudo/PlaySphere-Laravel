# IMS566 Presentation Guide

**Process:** Wellness Article Submission and Approval. An Admin writes and submits an article, a Super Admin approves or returns it, and players read it on the website.

Step by step, with preparation and help: [DEMONSTRATION_GUIDE.md](DEMONSTRATION_GUIDE.md). Requirements and marks: [IMS566_REQUIREMENTS_MAPPING.md](IMS566_REQUIREMENTS_MAPPING.md).

## Order of the presentation, about 20 minutes

| Minutes | Part | Speaker |
|---|---|---|
| 1 | Problem and aim: stress in study and work; short, rewarding breaks | |
| 2 | What existed before, what was built for IMS566 | |
| 2 | Architecture: one Laravel application, two sides, one database (E44) | |
| 1 | ERD: players, games and rewards; administrators and articles (E41 to E43) | |
| 10 | Demonstration | |
| 2 | Security and tests: roles on the server, ledger, 460 tests | |
| 1 | Limitations and next steps, honestly | |
| 1 | What the group learned | |

Every member speaks. Fill in the names.

Laravel is not only the admin side: accounts, rewards, challenges, leaderboard, community and saved games run on it too. HTML, CSS and JavaScript show the pages and run the games.

## Likely questions

| Question | Short answer |
|---|---|
| Why Laravel? | Login protection, database migrations and tests are included; supported until March 2028 |
| Why two logins? | Players and administrators have different data and rules |
| How do you prevent cheating? | The game only claims a result. The server checks ticket, time and score and pays once a day. A believable score can still be invented; that would need a different kind of game |
| What if two people review at once? | The article is locked; the second person gets a message |
| How are passwords stored? | As bcrypt hashes. Nobody can read them |
| Who may delete? | An Admin their own drafts, into a bin. Published articles only a Super Admin |

## Open for the group

- Roles and contributions of the members, contact information, reflection.
- Report and manual as **one PDF**: complete the draft in [PROJECT_REPORT.md](PROJECT_REPORT.md).
- Say clearly what existed before and what was built for IMS566, and declare the use of AI as your lecturer requires.
- Every member should be able to explain their part of the code.
