# The widget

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

| Parameter | Values | Meaning |
|---|---|---|
| `mode` | `inline` (default), `modal` | Embedded in the page, or behind a trigger button |
| `form` | `login`, `register`, `recover`, `reset` | Which credential form to show |
| `credentials` | `1` (default), `0` | Show the e-mail/password forms |
| `providers` | `1` (default), `0` | Show the provider buttons |
| `onetap` | `1` (default), `0` | Include the One Tap prompt, when it is enabled |
| `trigger` | any string | Modal trigger label |
| `class` | any string | Extra classes on the wrapper |
| `return` | a site-relative path | Where to land afterwards |

The modal is progressive: with JavaScript off the dialog renders inline, so the trigger is never a dead button.

[![Modal mode](https://raw.githubusercontent.com/elcreator/videoassets/main/aSocial/04-modal-mode.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aSocial/04-modal-mode.mp4)

[![Provider buttons only, and a social sign-up](https://raw.githubusercontent.com/elcreator/videoassets/main/aSocial/05-buttons-only-social-sign-up.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aSocial/05-buttons-only-social-sign-up.mp4)

[![E-mail and password only](https://raw.githubusercontent.com/elcreator/videoassets/main/aSocial/06-credentials-only.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aSocial/06-credentials-only.mp4)

## Google One Tap and automatic sign-in

One Tap needs a package the rest does not. Install it through the CMS:

```bash
php artisan asocialauth:packages                     # what is installed, what is missing
php artisan asocialauth:packages --install=onetap
```

```env
ASOCIALAUTH_GOOGLE_ONE_TAP=true
ASOCIALAUTH_GOOGLE_AUTO_SELECT=true   # default; false always asks for one click
```

`[[aSocialAuthLogin]]` and `[[aSocialAuthButtons]]` then include the prompt, and `[!aSocialAuthOneTap!]` puts it on any other page — place it inside `<body>`. Call the snippet uncached (`[! !]`): it carries this session's nonce and CSRF token. However many widgets are on a page, it prompts once.

A first-time visitor confirms with one click. After that, Google signs them in without one, provided they are signed in to exactly one Google account they have already used here. The browser decides, not this package: Chrome allows one automatic attempt per ten minutes and may ask for one confirmation, and Safari and Firefox always need a click.

In the Google console add your site under **Authorized JavaScript origins** (scheme and host only). For local work add both `http://localhost` and `http://localhost:<port>`; anything else has to be HTTPS.

- **Without the package it is absent.** Nothing else is affected; the event log says once a day what to install.
- **Same account as the button.** The identity is the `google` one, so linking, e-mail matching, registration and the login pipeline, second factor included, behave exactly the same.
- **Front end only.** It always opens a web session, whatever the visitor's role, and is off entirely under `context: mgr`.
- **Signing out sticks.** Logging out through `\UserManager::logout()`, or anything that fires `OnWebLogout`, holds automatic sign-in back until the next social sign-in. The prompt is still offered.
- **No loops.** After a refused attempt the prompt stays away for ten minutes.
- **CSP.** If you send one, allow `https://accounts.google.com/gsi/client` in `script-src`, `https://accounts.google.com/gsi/style` in `style-src` and `https://accounts.google.com/gsi/` in `frame-src` and `connect-src`. The prompt's own script is inline.

[![Optional packages command](https://raw.githubusercontent.com/elcreator/videoassets/main/aSocial/16-packages-command.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aSocial/16-packages-command.mp4)

## Styling

Every element carries a stable, prefixed class and every colour is a custom property, so a retint is a handful of declarations with no specificity fight:

```css
.asocialauth {
    --asa-accent: #c0392b;
    --asa-radius: 4px;
    --asa-bg: #fff;
}
.asocialauth__btn--google { border-color: #4285F4; }
```

| Class | Element |
|---|---|
| `.asocialauth` | wrapper; carries the `--asa-*` properties |
| `.asocialauth--login` / `--identities` | which widget |
| `.asocialauth--inline` / `--modal` | presentation |
| `.asocialauth__panel`, `__inner`, `__trigger`, `__close` | modal chrome |
| `.asocialauth__btn`, `__btn--{slug}` | a provider button |
| `.asocialauth__form`, `__field`, `__label`, `__input`, `__submit`, `__links` | credential forms |
| `.asocialauth__list`, `__item`, `__unlink` | linked accounts |
| `.asocialauth__divider`, `__msg`, `__msg--error`, `__msg--ok` | shared bits |

Styling it yourself? Drop the packaged CSS entirely:

```env
ASOCIALAUTH_INLINE_STYLES=false
```

Or replace a whole view without publishing:

```php
'ui' => ['views' => ['login' => 'mytheme::auth.box']],
```

[![Retinting with custom properties](https://raw.githubusercontent.com/elcreator/videoassets/main/aSocial/15-styling.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aSocial/15-styling.mp4)
