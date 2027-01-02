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

Password forms, social sign-in and account linking use the selected context even if the other session is active. For example, a customer signing in to the site leaves an open manager session intact. Linking and unlinking require a signed-in user in the selected context.

With `auto`, a request from this site's manager page selects `mgr`. A missing or foreign `Referer` defaults to `web`. The callback uses the context saved before leaving for the provider. The identities widget reads the current page's CMS context when it renders.

The identities widget includes a session reference to the displayed account. Old forms stop working if that user signs out or another user takes their place. If you published the identities view, copy the `_asa_account` field and link parameter from the [current template](../views/widget/identities.blade.php). Custom forms without a reference still work with a fixed context or a single session. With two active sessions in `auto`, the reference is required for linking, unlinking and email changes.

Manager sign-in requires `ASOCIALAUTH_CONTEXT=mgr` or `auto`. Password and social sign-ins check the user's role before entering the manager login pipeline. Role 1 and roles granting `access_permissions` are allowed. Role 0 is refused. One Tap remains web-only.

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
