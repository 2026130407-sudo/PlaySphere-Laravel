# Article Workflow

```text
              submit                 approve
   DRAFT  ------------->  PENDING  ------------->  PUBLISHED  --> visible for players
                          |     ^                       |
          return with a   |     |  submit again         |  move to draft
          comment         v     |                       v
                          RETURNED                    DRAFT
```

There is no way from Draft or Returned directly to Published.

| Status | Meaning | Who can change the text |
|---|---|---|
| Draft | Being written | Author, Super Admin |
| Pending | Waiting for review | Nobody, so the reviewer approves exactly what was submitted |
| Returned | Corrections requested | Author, Super Admin |
| Published | Approved, on the player side | Super Admin |

## Steps

| Step | Who | What the system does |
|---|---|---|
| Create, save, preview | Admin, Super Admin | Checks the fields. The preview saves nothing |
| Submit | Author, Super Admin | Needs at least one source. Records person and time; notifies the author, the person who submitted, and all active Super Admins |
| Approve | Super Admin | Publishes; records reviewer and time; notifies the author |
| Return | Super Admin | Needs a comment; saves it in the history; notifies the author |
| Correct and submit again | Author, Super Admin | The same article becomes Pending again; earlier comments stay |
| Move to draft | Super Admin | The article disappears from the player side and needs approval again; notifies the author |

**A Super Admin may approve their own article**, because a group may have only one Super Admin. The history shows both names.

## How mistakes are prevented

- Every step locks the article, checks its status again, and saves status, history, notifications and log together or not at all.
- Two clicks, or two reviewers at the same moment, give one result.
- If an article was submitted again while a reviewer had the old text open, the old page can no longer approve it.
- Players never see the reviewer's comments.
