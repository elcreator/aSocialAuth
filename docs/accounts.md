# How accounts work

## Linking

```
first sign-in with Google  →  social_accounts row  →  user #42
"connect Telegram" on the profile page  →  second row  →  user #42
```

Either identity now signs that user in. The widget is `[[aSocialAuthIdentities]]`; connecting goes through `/{prefix}/{provider}/link`, disconnecting through a CSRF-protected POST.

An identity already linked to someone else is **refused**, not moved — otherwise anyone who can authenticate with a provider could detach it from its owner.

By default a user cannot remove their last identity (`linking.allow_unlink_last`), because an account created socially holds no password its owner knows.

[![Linked accounts](https://raw.githubusercontent.com/elcreator/videoassets/main/aSocial/08-linked-accounts.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aSocial/08-linked-accounts.mp4)

## Matching by e-mail

A new identity whose e-mail matches an existing user is attached to that user rather than forking a second account — but only if the provider **verified** the address (`linking.require_verified_email`, on by default). With it off, any provider that lets a user type an arbitrary e-mail into their own profile becomes a way to claim the matching Evolution CMS account.

## Registration without an e-mail

Some sign-ins simply carry no address — Telegram and Steam never send one, X only does with an approved scope, and any provider returns none for a user who withheld consent. **The trigger is the empty field in the response, never the provider's name**: nothing in the package branches on which network a profile came from. Evolution CMS requires a unique non-empty e-mail on every user, so one is synthesised:

```
telegram-a1b2c3d4e5f6g7h8@social.invalid
```

`.invalid` is reserved by RFC 2606 and can never resolve, so nothing will try to deliver there and it cannot collide with a real address. The account works normally.

## Adding and proving an address later

An account that started without one can fill it in from the identities widget. The claim is held in `social_email_verifications` and a confirmation link is mailed; **only following that link writes the address onto the user** and sets `verified`.

That ordering is the security of the feature, not bookkeeping. E-mail is unique across users and `match_by_email` attaches new identities to whoever holds the address, so an unproven claim in the user row would let someone collect a stranger's Google identity — and block the rightful owner from registering it.

```php
'credentials' => [
    'verify_email'    => true,
    'verify_ttl'      => 1440,   // minutes
    'verify_redirect' => '/members/profile',
],
```

The link needs no page of your own: the route handles the token and redirects. Once confirmed, the account is promotable and `match_by_email` will work for it.

The mirror-image defence is `linking.require_local_verified_email` (on by default): a provider vouching for an address proves the *arriving* person owns it, not that the account already holding it does. Without this, self-registration with someone else's address would collect their identity.

[![Adding and proving an e-mail address](https://raw.githubusercontent.com/elcreator/videoassets/main/aSocial/09-add-and-verify-email.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aSocial/09-add-and-verify-email.mp4)

## Giving a social user manager rights

Yes, an administrator can — it is ordinary core behaviour. Open the user under **Users → Web user management**, pick a role, save. The form calls `\UserManager::setRole()`, the single door role changes go through, and it needs the `save_role` permission.

Two things worth knowing:

- Social accounts are created with **role 0** — "no user role", a web user with no manager access at all. Any other default would hand manager standing to whoever completes an OAuth flow.
- **A manager needs a real e-mail address.** Password recovery is the way back into a manager account and it works by e-mail; an account holding a `@social.invalid` placeholder has no route back if its provider is lost. Ask the owner to add a real address first — `Elcreator\aSocialAuth\Support\Promotion::canBecomeManager($userId)` answers this, and a warning is written to the event log if a role is granted anyway.

[![Manager role warning](https://raw.githubusercontent.com/elcreator/videoassets/main/aSocial/13-manager-role-warning.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aSocial/13-manager-role-warning.mp4)
