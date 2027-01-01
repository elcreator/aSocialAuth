# aSocialAuth

aSocialAuth helps [Evolution CMS](https://github.com/evolution-cms/evolution) site owners let visitors sign in without friction by offering social login, e-mail and password, or both in one widget, with every identity linked to one account.

[![The sign-in widget](https://raw.githubusercontent.com/elcreator/videoassets/main/aSocial/01-sign-in-widget.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aSocial/01-sign-in-widget.mp4)

- **Every provider the HybridAuth fork ships.** All 54 of them, catalogued as an enum. Enabling one is a config entry; there is no per-provider code.
- **One account, many identities.** Sign in with Google today, add Telegram tomorrow — both open the same account. Identities are rows, not columns, so the tenth provider costs what the first did.
- **Google One Tap.** Signs a returning visitor in without a click, on any page, into the same account as the Google button.
- **E-mail and password too.** Sign in, register, request a reset link, set a new password. A login box with nothing but third-party buttons strands everyone who uses none of them.
- **Registration without an e-mail address.** Whenever a provider returns none — Telegram, Steam, a user who withheld consent — the account still works, and the owner can add and verify an address later.
- **Configurable URLs.** Don't want `/asocialauth/`? Change one value.
- **A widget, not a fixed chrome.** Inline or modal, every hook a class, every colour a custom property, and the stylesheet can be turned off entirely.
- **Ready for whatever is in your login pipeline.** A captcha or TOTP pipe can tell a social attempt from a form post, and can ask the visitor for a code even though an OAuth callback has no form.

## Requirements

| Dependency | Version |
|---|---|
| PHP | 8.3+ |
| Evolution CMS | 3.5.2+ |
| elcreator/hybridauth | ^3.13.1 |
| firebase/php-jwt | 6.4+, only for Google One Tap |

## Installation

```bash
cd core
php artisan package:installrequire elcreator/asocialauth "*"
php artisan migrate
```

The CMS's own command adds the package to `core/custom/composer.json` and puts the previous state back when the
installation fails (Evolution CMS 3.5.9 and newer).

Then switch it on:

```env
ASOCIALAUTH_ENABLED=true
ASOCIALAUTH_GOOGLE_ENABLED=true
ASOCIALAUTH_GOOGLE_CLIENT_ID=123456789.apps.googleusercontent.com
ASOCIALAUTH_GOOGLE_CLIENT_SECRET=GOCSPX-…
```

A **Sign in with Google** button appears on the manager login page. Register the redirect URI shown by `/asocialauth/google/callback` in the Google console and you are done.

Optional publishing:

```bash
php artisan vendor:publish --tag=asocialauth-config   # core/custom/config/cms/settings/aSocialAuth.php
php artisan vendor:publish --tag=asocialauth-views
php artisan vendor:publish --tag=asocialauth-lang
```

### Languages

Every manager language Evolution CMS ships with is translated: `az be bg cs da de en es fa fi fr he it ja nl nn/no pl pt sv uk zh`. The active manager language is used automatically; anything else falls back to English.

## Quick start

The snippets, all of which take `&return=` to come back to the page they sit on.

```
[[aSocialAuthLogin]]                                   sign-in: forms + provider buttons
[[aSocialAuthLogin? &mode=`modal` &trigger=`Sign in`]]  the same, behind a dialog
[[aSocialAuthLogin? &form=`register`]]                  open on the registration form
[[aSocialAuthButtons]]                                  provider buttons only
[[aSocialAuthCredentials]]                              e-mail and password only
[[aSocialAuthIdentities]]                               linked accounts, for a profile page
[!aSocialAuthOneTap!]                                   Google One Tap on its own, for any page
```

Parameters, Google One Tap and styling: [docs/widget.md](docs/widget.md).

## Documentation

- [The widget](docs/widget.md): snippets, parameters, Google One Tap, styling
- [Configuration](docs/configuration.md): routes, context, providers, e-mail and password, worker mode
- [How accounts work](docs/accounts.md): linking, matching by e-mail, registration without an e-mail, manager rights
- [Login pipeline](docs/login-pipeline.md): captcha, TOTP and other interactive challenges
- [Protocols](docs/protocols.md): OAuth 2, OpenID, Apple and the `SameSite` session cookie
- [Database](docs/database.md): tables and the upgrade from the first release
- [Events](docs/events.md)
- [Security notes](docs/security.md)
- [Videos](docs/videos.md)

## Videos

More: [all 16 demo clips](docs/videos.md)

## Testing

```bash
composer install
composer test
```

354 unit tests, no database or booted CMS required.

## Security

How the package handles redirects, CSRF, One Tap tokens and manager access: [docs/security.md](docs/security.md).

## License

GPL-3.0-or-later
