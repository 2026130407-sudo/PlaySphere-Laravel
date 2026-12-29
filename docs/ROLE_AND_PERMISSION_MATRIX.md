# Roles and Permissions

## Admin side

| | Super Admin | Admin | Moderator |
|---|---|---|---|
| Read published articles | Yes | Yes | Yes |
| Read pending and returned articles with comments | All | Own | All |
| Read drafts | All | Own | No |
| Create and submit articles | Yes | Yes | No |
| Edit articles | All except pending | Own drafts and returned | No |
| Move to bin and restore | All except pending | Own drafts only, not returned ones | No |
| Approve, return, move to draft | Yes | No | No |
| Manage categories | Yes | Yes | No |
| Reports and dashboard | All articles | Own articles | All except drafts |
| Number and activity of players on the dashboard | Yes | No | No |
| See games and their activity | Yes | Yes | Yes |
| Add, upload, preview and edit games that are not published | Yes | Yes | No |
| Manage game categories | Yes | Yes | No |
| Publish, unpublish, archive, delete and restore games; edit published games | Yes | No | No |
| Rewards of games, approved websites | Yes | No | No |
| Export to PDF | What they may read | What they may read | What they may read |
| Manage accounts | Yes | No | No |
| Activity log | Everyone's | Own actions | Own actions |
| Own notifications and password | Yes | Yes | Yes |

The permissions are defined once in `app/Enums/RoleName.php`. Policies and middleware check them on the server for every request. Hidden buttons are only a convenience.

No administrator page shows private data of players. The dashboard of the Super Admin shows only how many there are.

## Player side

| | Guest | Player |
|---|---|---|
| Play games, read guides and articles | Yes | Yes |
| Read community and leaderboard | Yes | Yes |
| Progress | Only in the browser | In the account |
| Post, comment, like | Only a trial in their own browser | Yes |
| Edit and delete | No | Only their own |
| Appear on the leaderboard | No | Yes, unless switched off |

An administrator account is not a player account. Both can be logged in at the same time in one browser.
