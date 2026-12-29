# Authentication and Authorization

*Authentication* asks who somebody is. *Authorization* asks what this person may do.

## Two logins

| | Player side | Admin side |
|---|---|---|
| Laravel guard | `player` | `admin` |
| Table | `users` | `admins` |
| Who creates the account | The player, on the register page | A Super Admin, or `php artisan admin:create-super` for the first one |
| Login with | Username or email; Google, Facebook or Apple if set up | Email only |
| Ends | When the browser closes, or after one day without use | When the browser closes, or after 60 minutes without use |
| Stay logged in | No | **Keep me logged in on this computer** |
| Forgotten password | Link by email, 60 minutes, once | A Super Admin resets it |
| Wrong logins in 15 minutes | 5 per account and connection, 40 per connection, 50 per account | 5 per account and connection, 30 per connection, 50 per account |

An account of one side cannot log in on the other. One browser can be logged in on both sides; logging out or changing the password on one side leaves the other alone.

## What happens at login

1. The limits are checked. Too many attempts: wait 15 minutes.
2. The password is compared with its bcrypt hash. For an unknown account a hash is calculated too, so the answer takes the same time.
3. A blocked account gets the same message as a wrong password.
4. The session gets a new number, so an old one is worthless.
5. The player's page gets a token. A tab from before a login or logout cannot write into the account that is open now.

## Login with Google, Facebook or Apple

Only for players. The admin side has its own table and login and never uses it. New accounts are always ordinary players.

1. PlaySphere sends the browser to the provider with a random state, kept in the session. Google also gets PKCE, Apple a nonce.
2. The answer must carry the same state, within 15 minutes, once. The callback address comes only from the settings.
3. The person is looked up in `social_accounts` by provider and account number. **An email address never logs anybody in.**
4. If the address already belongs to an account, its password is needed once to connect the provider. Only an address that the provider has confirmed becomes the address of a new account; Facebook does not say so, therefore never.
5. Access tokens are not stored.

Apple sends its answer as a form from its own website, without the login cookie. The route in `routes/apple.php` has no session and passes the answer, encrypted, to the normal callback. So Laravel's protection against forged requests stays on everywhere, and the cookie stays `SameSite=Lax`.

Code: `SocialController`, `SocialLogin`, `SocialProvider`, `SocialIdentity`. Setup: [SOCIAL_LOGIN_SETUP_GUIDE.md](SOCIAL_LOGIN_SETUP_GUIDE.md).

## Checks on every request

| Check | File |
|---|---|
| Is somebody logged in? | `auth:player`, `auth:admin` in `routes` |
| Was the password changed on another device? | `app/Http/Middleware/EndOldLogins.php` |
| Is the account still active? | `EnsurePlayerIsActive.php`, `EnsureAdminIsActive.php` |
| Does the request come from our own page? | Laravel's request protection and `CheckApiRequest.php` |
| Does the role have the permission? | `can:...` in `routes/admin.php` |
| May this person touch this article? | `app/Policies/ArticlePolicy.php` |
| Is the status right? | `app/Services/ArticleWorkflow.php`, with a lock on the article |
| Does this post belong to this player? | `app/Services/Player/Community.php` |

Typing an address by hand or changing a form does not help: the checks are on the server, not in the menu.

## Permissions

Defined once in `app/Enums/RoleName.php`:

| Permission | Super Admin | Admin | Moderator |
|---|---|---|---|
| View articles | Yes | Yes | Yes |
| Write articles | Yes | Yes | No |
| Edit all articles | Yes | No | No |
| View all submissions | Yes | No | Yes |
| Review articles | Yes | No | No |
| Manage categories | Yes | Yes | No |
| Manage administrators | Yes | No | No |
| View the whole activity log | Yes | No | No |
| View games | Yes | Yes | Yes |
| Manage games | Yes | Yes | No |
| Publish games | Yes | No | No |
| Manage approved websites | Yes | No | No |

What this means for each page: [ROLE_AND_PERMISSION_MATRIX.md](ROLE_AND_PERMISSION_MATRIX.md).

## Tests

`AccountTest`, `PageTest`, `ProfileTest`, `CommunityTest`, `SocialLoginTest` (player side); `LoginTest`, `RoleTest`, `AdminAccountTest`, `WorkflowTest`, `ReportTest`, `GameTest` (admin side).
