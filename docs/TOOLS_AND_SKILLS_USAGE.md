# Tools and Skills

## Tools

| Tool | Version | Used for |
|---|---|---|
| Claude Code (AI assistant) | Claude Opus 5.6 | Analysis, program code, tests and these documents |
| Laragon | Windows 11 | PHP, MySQL and Apache on this computer |
| PHP, Laravel | 8.3.33, 13.49.0 | The application |
| MySQL | 8.4.3 | Database. For tests, temporary servers were used, not the owner's |
| Composer, Node.js | 2.10.3, 22.23.2 | Packages, styles |
| PHPUnit, Laravel Pint | 12.5.51, 1.33.0 | Automatic tests, code style |
| Built-in browser of the Claude app, Google Chrome | | Browser tests, screenshots. Scripts played the games in Chrome with real key and mouse events |
| Mermaid | | Diagrams |
| three.js, Google Chrome | 0.170 | Drawing the 24 game covers from scenes written as program code, see [ARTWORK_ATTRIBUTION.md](ARTWORK_ATTRIBUTION.md). Not part of the website |

## Abilities of Claude Code

| Ability | Available | Used | For, or why not |
|---|---|---|---|
| Files, terminal | Yes | Yes | The whole project |
| Built-in browser | Yes | Yes | Tests of pages, games and roles |
| Reading web pages | Yes | Yes | The sources in [RESEARCH_REFERENCES.md](RESEARCH_REFERENCES.md) |
| Skill for charts | Yes | Yes | Charts of the admin dashboard |
| Assistants working in parallel | Yes | Reading web pages; three independent reviews of security, correctness and documents (reading only) | Their findings were checked in the code before anything was changed. Several writers in the same files would disturb each other |
| Skills for Word, PDF, slides | Yes | No | The documents are Markdown files |
| Skill or integration for Laravel or MySQL | No | No | Terminal used instead |
| GitHub | Browser and terminal | Yes | Private repository in the owner's account, with the owner's approval. Claude is not a collaborator |
| Real phones, screen reader, mail account | No | No | Listed as not tested or blocked in [TESTING_REPORT.md](TESTING_REPORT.md) |

**About AI assistance:** most of the program code, tests and documents were written with Claude Code. Ask your lecturer how this has to be declared, and make sure that every group member can explain the parts they present.
