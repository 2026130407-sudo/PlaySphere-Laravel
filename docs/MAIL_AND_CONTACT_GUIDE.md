# Email and Contact Form Guide

## 1. State

| Function | Now |
|---|---|
| Forgotten password (players) | Complete. The email is **not sent**: `MAIL_MAILER=log` writes it into `storage\logs\laravel.log` |
| Contact form on the About page | **Demonstration only.** It stores nothing and sends nothing, and says so |
| Everything else | Uses no email |

**Tested on 29 December 2026:** sending over SMTP to a test mailbox on the same computer (Mailpit, which comes with Laragon). The email arrived, its link worked once, and an unknown address got no email. **Not tested:** a real mailbox, because no mail account was available. Do not present that as tested.

## 2. Connect a real mail account

You need an account whose provider allows sending by SMTP. Take server name and port from the help pages of the provider. Many providers want a separate app password; Google, for example, offers one only when 2-Step Verification is on, and says itself that app passwords are not recommended in most cases.

1. Open `.env` (never `.env.example`) and change:

| Setting | Value |
|---|---|
| `MAIL_MAILER` | `smtp` |
| `MAIL_HOST` | Server of the provider |
| `MAIL_PORT` | Port of the provider |
| `MAIL_SCHEME` | `null`. Laravel then encrypts from the start on port 465, and on other ports as soon as the server offers it |
| `MAIL_USERNAME` | Account |
| `MAIL_PASSWORD` | Password or app password |
| `MAIL_FROM_ADDRESS` | An address that this account may use |
| `APP_URL` | The address of the website. The link in the email starts with it |

2. Load the new settings:

```powershell
php artisan optimize:clear
```

3. Test with your own account: Login > **Forgot your password?** > your email. Check inbox and spam folder, open the link, set a password.
4. If nothing arrives, the reason is in `storage\logs\laravel.log`.

**Safety:** the password is only in `.env`, which Git ignores. Do not show `.env` on a screen that is shared. Send tests only to addresses whose owners agreed.

### Try it without a mail account

Start Mailpit in Laragon. In `.env`, set `MAIL_MAILER=smtp`, `MAIL_HOST=127.0.0.1`, `MAIL_PORT=1025`, run `php artisan optimize:clear` and request a link. The email appears at http://127.0.0.1:8025. Nothing leaves the computer. Afterwards set `MAIL_MAILER=log` again.

## 3. Contact form: a plan for real messages

This is **not built**. First the group has to decide who reads the messages and how long they are kept.

| Part | Proposal |
|---|---|
| Table `contact_messages` | `id`, `name`, `email`, `subject`, `message`, `status` (new, read, answered), `handled_by` (administrator), `created_at` |
| Sending | `POST /contact` with a form request: all fields required, valid email, at most 2,000 characters |
| Against spam | At most 3 messages an hour from one connection, and a hidden field that only programs fill in |
| Admin side | New permission `view-messages`, a list with filter and a detail page. Texts are shown as text |
| Notification | The existing `admin_notifications`; later also an email |
| Privacy | A sentence next to the form that says who reads the message and when it is deleted; delete old ones automatically |
| Tests | Sending, limits, roles, escaping of texts |

Storing first and notifying second is better than only sending an email: no message is lost when the mail server fails.
