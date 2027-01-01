# IMS566 Requirements Mapping

Source: *IMS566 Guideline Group Project*, as listed in the group's own submission checklist. **Process of the project:** running a digital wellness platform. Players, games, results and rewards are managed by the system, and wellness articles go through a submission and approval process, which shows the complete form workflow.

## 1. System (section 3.1)

| Requirement | State | Show it here | Evidence |
|---|---|---|---|
| Real-world process, approved by the lecturer | Implemented. The group confirms the approval | [ARTICLE_WORKFLOW.md](ARTICLE_WORKFLOW.md) | E27 to E34 |
| Database schema and ERD | Done | [DATABASE_ERD.md](DATABASE_ERD.md), [DATA_DICTIONARY.md](DATA_DICTIONARY.md) | E41 to E43, T01 |
| Back-end framework | Done: Laravel 13 | [APPLICATION_STRUCTURE.md](APPLICATION_STRUCTURE.md) | |
| CSS framework | Done: Bootstrap 5.3 on the admin side | `/admin` | E21 |
| Login and logout | Done, for both sides | `/login`, `/admin/login` | E03, E20 |
| Input form | Done | `/admin/articles/create` | E22 |
| Data listing | Done | `/admin/articles` | E40 |
| Detail view | Done | Click a title | E23 |
| Update | Done | **Edit** | E24 |
| Delete | Done, with bin and restore | **Move to bin** | E25, E26 |
| Search and filter | Done | Articles, Users, Games, Reports, Activity log | E35, E37 |
| Export to PDF | Done: list, article, four reports | **Export to PDF** | E45 to E47 |
| Responsive navigation and pages | Done at 14 screen sizes in Chrome, [report](PHASE_3_RESPONSIVE_AND_FINAL_POLISH_REPORT.md). Real devices: open | Make the window narrow | E13 to E15, E40 |

Laravel also runs the player side: accounts, rewards, challenges, saved games, community and leaderboard. Administrators manage the games and look up players.

## 2. Source code (section 3.2)

| Requirement | State |
|---|---|
| Source code on GitHub | Done, public: https://github.com/2026130407-sudo/PlaySphere-Laravel |
| Clean, structured, commented code | Done, checked with Laravel Pint |

## 3. Report and user manual (section 3.3), as one PDF

[PROJECT_REPORT.md](PROJECT_REPORT.md) is a draft in this order. It also exists as a Word file for the group: `docs/report/PlaySphere-IMS566-Report-Draft.docx`.

| Section | State |
|---|---|
| a) Introduction | Draft ready |
| b) GitHub link | Ready. The repository is public |
| c) ERD | Ready |
| d) System requirements | Ready |
| e) User interface | Ready |
| f) Features with screenshots | Ready |
| g) Workflow of the form, CRUD cycle | Ready |
| h) Roles and contributions of the team | **Open: only the group can write this** |
| i) Contact information | **Open: only the group can write this** |
| j) Conclusion and reflection | Conclusion as a draft. **Reflection: only the group can write this** |

## 4. Marks (50)

| Criterion | Marks | Material |
|---|---|---|
| System design and database | 6 | [DATABASE_DESIGN.md](DATABASE_DESIGN.md), [DATABASE_ERD.md](DATABASE_ERD.md), [DATA_DICTIONARY.md](DATA_DICTIONARY.md) |
| Authentication | 4 | [AUTHENTICATION_AND_AUTHORIZATION.md](AUTHENTICATION_AND_AUTHORIZATION.md), `LoginTest`, `AccountTest` |
| CRUD | 10 | [ADMIN_FEATURES.md](ADMIN_FEATURES.md), `ArticleTest`, `CategoryTest` |
| Search and data export | 4 | Articles, Reports, PDF |
| User interface and responsiveness | 6 | Pictures in `docs/evidence` and `docs/screenshots` |
| Navigation and usability | 4 | Manuals for players, administrators and moderators |
| Code quality and framework | 4 | [APPLICATION_STRUCTURE.md](APPLICATION_STRUCTURE.md), [TECHNICAL_DECISIONS.md](TECHNICAL_DECISIONS.md), 460 tests |
| Report and user manual | 6 | [PROJECT_REPORT.md](PROJECT_REPORT.md) |
| Presentation and teamwork | 6 | [DEMONSTRATION_GUIDE.md](DEMONSTRATION_GUIDE.md), [IMS566_PRESENTATION_GUIDE.md](IMS566_PRESENTATION_GUIDE.md) |

## 5. Ask the lecturer

- Presentation in Week 13 or Week 14: the brief names both.
- What has to be declared about help from AI, and about the PlaySphere website that existed before.
