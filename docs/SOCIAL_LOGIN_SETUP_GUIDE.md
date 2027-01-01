# Login with Google, Facebook and Apple: Setup Guide

The program is ready. Each provider works only after you have made an app there and written its values into your own `.env`. Until then its button is switched off, and email and password work as before.

**Never put the values into Git, a chat, an email or a screenshot.** `.env` stays on your computer.

## What you need

| Provider | Account | Works on this computer? | Values in `.env` |
|---|---|---|---|
| Google | Google account | Yes | `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI` |
| Facebook | Facebook account, registered as Meta developer | Yes, while the app is in development mode, for people with a role in the app | `FACEBOOK_CLIENT_ID`, `FACEBOOK_CLIENT_SECRET`, `FACEBOOK_REDIRECT_URI` |
| Apple | Membership in the Apple Developer Program, which costs a yearly fee | **No.** Apple refuses `localhost` and IP addresses. You need a real domain with https | `APPLE_CLIENT_ID`, `APPLE_REDIRECT_URI`, `APPLE_TEAM_ID`, `APPLE_KEY_ID`, `APPLE_PRIVATE_KEY` |

The providers change their pages from time to time. If a name here differs from what you see, follow their page.

## Step 1: Add the new table (once)

Make a backup first: [BACKUP_AND_RESTORE_GUIDE.md](BACKUP_AND_RESTORE_GUIDE.md). Then, in the project folder:

```powershell
php artisan migrate
```

It adds the table `social_accounts` and allows `users.email` and `users.password` to be empty. No player, XP, points or saved game changes.

## Step 2: The address

Google accepts the normal address of PlaySphere on this computer, `http://127.0.0.1:8001`, so nothing has to be changed for Google. Facebook prefers `http://localhost:8001`, see step 4.

`localhost` and `127.0.0.1` are the same computer, but a browser keeps a separate login for each. If somebody starts the login at the other one, PlaySphere first moves them to the address of the callback.

## Step 3: Google

**Show the two addresses you need.** In the project folder:

```powershell
php artisan google:check
```

**At Google**

1. Open the [Google Auth Platform](https://console.cloud.google.com/auth/overview) and make a project, for example "PlaySphere".
2. Choose **Get started**. App name: `PlaySphere`. User support email and contact address: your own. Audience: **External**.
3. Open **Clients > Create client**. Application type: **Web application**.
4. **Authorized JavaScript origins:** `http://127.0.0.1:8001` (optional, PlaySphere does not use it)
5. **Authorized redirect URIs:** exactly `http://127.0.0.1:8001/auth/google/callback`
6. Choose **Create**. Google shows the client ID and the client secret. Copy the secret now; later it may not be shown again.
7. Under **Audience > Test users**, add the Google addresses that will try the login while the app is in the status **Testing**.

Under **Data Access** nothing has to be added. PlaySphere asks only for `openid`, `email` and `profile`.

**In `.env`**, without spaces or quotation marks:

```
GOOGLE_CLIENT_ID=your-google-client-id
GOOGLE_CLIENT_SECRET=your-google-client-secret
GOOGLE_REDIRECT_URI=
```

`GOOGLE_REDIRECT_URI` stays empty. PlaySphere then uses `APP_URL` followed by `/auth/google/callback`.

**Test the values.** Save `.env` and run the command again. It asks Google about the client ID, the callback address and the secret, and says which one is wrong. It never shows the values.

```powershell
php artisan google:check
```

Then open http://127.0.0.1:8001/login and choose **Continue with Google**.

For the public website choose **Publish app** under **Audience**.

### Test with your real Google account

The settings are accepted by Google. Only a person can do the last step. Nobody needs your password or the client secret for it, also no assistant.

1. Google Auth Platform > **Audience**: if the status is **Testing**, your Google address must be in the list **Test users**. Only these addresses can log in, at most 100.
2. Start PlaySphere and open http://127.0.0.1:8001/login, not `localhost` and not the network address.
3. Choose **Continue with Google**, log in at Google and agree to name and email.
4. PlaySphere asks for a username the first time. Choose one. **Expected:** a new account with 0 XP and 0 points.
5. Log out and choose **Continue with Google** again. **Expected:** the same account, no second one.
6. Log out, choose Google again and cancel there. **Expected:** the login page with a message, nobody is logged in.
7. Open http://127.0.0.1:8001/admin. **Expected:** the Admin Login. A Google player never becomes an administrator.

If the address already belongs to a PlaySphere account, PlaySphere asks once for the password of that account before it connects both.

| Point | OK or message |
|---|---|
| First login | |
| Second login, same account | |
| Cancelled login | |
| No access to the admin side | |

## Step 4: Facebook

1. Open [Meta for Developers](https://developers.facebook.com/apps/) and create an app for signing in with Facebook Login.
2. Under **App settings > Basic** you find the app ID and the app secret.
3. In the settings of **Facebook Login**, leave **Strict Mode** and **Enforce HTTPS** on. On this computer, `http://localhost` is reported to be allowed automatically while the app is in development mode. Try it; we found no official page that confirms it.
4. Make sure that the permission `email` is available for the app. `public_profile` is always included.
5. Write into `.env`:

```
FACEBOOK_CLIENT_ID=your-facebook-app-id
FACEBOOK_CLIENT_SECRET=your-facebook-app-secret
FACEBOOK_REDIRECT_URI=http://localhost:8001/auth/facebook/callback
```

The button for Facebook appears below the one for Google as soon as both values are there. The same is true for Apple.

In **development mode** only people with a role in the app (administrator, developer, tester) can log in. For everybody else the app must be switched to **Live**; Meta then asks for a privacy policy and possibly more. On the public website add the https callback under **Valid OAuth Redirect URIs**.

## Step 5: Apple (later, with a domain)

1. Join the [Apple Developer Program](https://developer.apple.com/programs/). Decide this yourself: it costs money.
2. Open [Certificates, Identifiers & Profiles](https://developer.apple.com/account/resources/identifiers/list). Make an **App ID** with **Sign in with Apple**.
3. Make a **Services ID**. Its identifier is `APPLE_CLIENT_ID`. Choose **Sign in with Apple > Configure**, enter your domain and the return URL `https://your-domain/auth/apple/callback`.
4. Under **Keys** make a key for **Sign in with Apple** and download the `.p8` file. This is possible only once. Keep it **outside** the project folder.
5. Write into `.env`:

```
APPLE_CLIENT_ID=your-services-id
APPLE_REDIRECT_URI=https://your-domain/auth/apple/callback
APPLE_TEAM_ID=your-team-id
APPLE_KEY_ID=your-key-id
APPLE_PRIVATE_KEY=D:/private/AuthKey_your-key-id.p8
```

PlaySphere makes the client secret from the key at every login, so `APPLE_CLIENT_SECRET` stays empty. (Without the key you can enter a finished secret there; Apple accepts it for at most six months.)

If players hide their address, Apple gives a private relay address. To send email to it, for example for a password reset, register your sending domain at Apple under **Services > Sign in with Apple for Email Communication**.

## Step 6: Load the settings and test

```powershell
php artisan optimize:clear
```

Restart PlaySphere. Then test each provider yourself: a new account, log out, come back, cancel. Only after that may you say that a provider works.

## On a public website

Set `APP_URL=https://your-domain`, the three callback addresses with `https://your-domain/...`, and `SESSION_SECURE_COOKIE=true`. Enter the same callback addresses at the providers. Nothing in the program has to be changed.

## How it works for players

| Situation | What happens |
|---|---|
| New person | Chooses a username (a suggestion is filled in), then the account is made |
| Comes back | Is logged in to the same account. The person is recognised by the account number at the provider, never by the email address |
| Email address already belongs to a PlaySphere account | Nobody is logged in. The player enters the PlaySphere password once; then the provider is connected |
| No address, or not confirmed (always so with Facebook) | Account without an email address. The player can set a password and log in with the username |
| Wants several providers | **Profile > Settings > Account & Data > Connected accounts** |
| Removes the only way to log in | Refused until a password is set |

**Stored:** provider, account number there, email address there, dates. **Not stored:** access tokens and passwords of the provider.

## Problems

| Message | Reason |
|---|---|
| The button for Google is grey, "not set up on this copy of PlaySphere yet" | Values missing in `.env`, table missing (step 1), or old settings in the cache (step 6). Apple: callback without https, or the key file is not found |
| `redirect_uri_mismatch` (Google), "URL blocked" (Facebook), `invalid_redirect_uri` (Apple) | The callback address is not the same on both sides. `http` or `https`, host, port and every letter count |
| "This sign-in has expired or was started in another window" | More than 15 minutes, the Back button, or a change between `localhost` and `127.0.0.1` |
| "… could not confirm the sign-in right now" | A fault at the provider. The kind of fault is in `storage/logs/laravel.log` |
| "… is not set up correctly on this website" | The provider does not accept the client ID or the secret. For Google: `php artisan google:check` |
| "… cannot be reached at the moment" | No internet connection, or the provider does not answer |
| "Access blocked" on the page of Google | Error 401 `invalid_client`: wrong client ID. Error 403 `access_denied`: add the person under **Audience > Test users** |
| `invalid_client` (Apple) | Team ID, key ID, Services ID and key file do not belong together |

## Sources

[Google: OAuth for web servers](https://developers.google.com/identity/protocols/oauth2/web-server), [Google: audience and test users](https://support.google.com/cloud/answer/15549945), [Meta: login security](https://developers.facebook.com/docs/facebook-login/security), [Meta: app modes](https://developers.facebook.com/docs/development/build-and-test/app-modes), [Apple: Sign in with Apple on the web](https://developer.apple.com/help/account/configure-app-capabilities/configure-sign-in-with-apple-for-the-web), [Apple: other platforms, no localhost or IP address](https://developer.apple.com/documentation/signinwithapple/incorporating-sign-in-with-apple-into-other-platforms), [Apple: client secret](https://developer.apple.com/documentation/accountorganizationaldatasharing/creating-a-client-secret), [Apple: private email relay](https://developer.apple.com/help/account/configure-app-capabilities/configure-private-email-relay-service). Read on 29 December 2026; of two Apple pages only an extract could be read.
