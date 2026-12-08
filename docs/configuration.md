# Configuration

## Routes

```php
'routes' => [
    'prefix'   => 'auth',
    'patterns' => [
        'login'    => 'in/{provider}',
        'callback' => 'in/{provider}/back',
    ],
],
```

gives `/auth/in/google` and `/auth/in/google/back`. Callback URLs are derived from the same values, so they always follow the prefix — **re-register the redirect URI in each provider's console after changing it on a live site.**

[![Configurable URL prefix](https://raw.githubusercontent.com/elcreator/videoassets/main/aSocial/14-url-prefix.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aSocial/14-url-prefix.mp4)

## Context

Evolution CMS 3.x keeps manager users and web users in one `users` table, separated only by role, so the same OAuth round trip can open either kind of session.

| `context` | Effect |
|---|---|
| `mgr` | Manager session; requires a role granting manager access |
| `web` (default) | Front-end session, for a member area |
| `auto` | Whichever side the flow started on |

Manager login requires an explicit `ASOCIALAUTH_CONTEXT=mgr` or `auto`. Every manager social sign-in, including a resumed challenge, checks the user's current role before entering the login pipeline. Role 0 is refused; administrator role 1 and roles granting `access_permissions` are allowed. A Referer header only selects a requested context and never grants manager access.

[![Sign in buttons on the manager login page](https://raw.githubusercontent.com/elcreator/videoassets/main/aSocial/10-manager-login-button.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aSocial/10-manager-login-button.mp4)

## Providers

The five scaffolded in the config are only a starting point. Any of the 54 slugs in `Elcreator\aSocialAuth\Enums\SocialProvider` works:

```php
'providers' => [
    'discord' => [
        'enabled' => true,
        'keys'    => ['id' => env('…'), 'secret' => env('…')],
        'sort'    => 60,
    ],
],
```

A provider whose required credentials are empty stays hidden even with `enabled => true`, so a half-filled `.env` never renders a button that would fail on click. The OpenID-based providers (`openid`, `steam`, `aolopenid`, …) require no credentials at all.

Something the catalogue has never heard of — an in-house Keycloak realm, a fork:

```php
'custom_providers' => [
    'acme' => [
        'enabled' => true,
        'label'   => 'Acme SSO',
        'adapter' => 'Keycloak',
        'keys'    => ['id' => '…', 'secret' => '…'],
        'extra'   => ['url' => 'https://sso.acme.test/'],
    ],
],
```

## E-mail and password

```php
'credentials' => [
    'login'       => true,   // on by default
    'register'    => false,  // opt in: installing a login widget must not open sign-ups
    'recover'     => true,
    'login_field' => 'both', // 'email' | 'username' | 'both'
    'reset_path'  => '/account/reset',
],
```

`reset_path` is the page carrying `` [[aSocialAuthCredentials? &form=`reset`]] ``. **Front-end recovery does nothing until you set it** — the core's `PasswordRecoveryService` only ever builds a *manager* reset link and returns early on the front end, leaving the mail to an extra. This package sends it, but it needs to know where to point.

[![Registration](https://raw.githubusercontent.com/elcreator/videoassets/main/aSocial/02-register.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aSocial/02-register.mp4)

[![Recover and reset a password](https://raw.githubusercontent.com/elcreator/videoassets/main/aSocial/07-recover-and-reset-password.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aSocial/07-recover-and-reset-password.mp4)

## Worker mode

Under the FrankenPHP workers of Evolution CMS 3.6 nothing carries over from one visitor to the next, and the redirect to a provider is an ordinary response, so a sign-in does not recycle the worker. As for any extension, restart the workers after changing `.env` or installing a package.
