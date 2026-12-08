# Protocols, and the two things that silently block them

HybridAuth's providers are not one protocol, and the differences are the kind that only surface once a site enables a particular one.

| Family | How it answers | Works out of the box? |
|---|---|---|
| OAuth 2 — Google, Facebook, Discord, GitHub, … | top-level GET redirect with `?code=` | yes |
| OpenID 2.0 — Steam, AOL | GET redirect (POST permitted) | yes; no credentials required |
| OpenID Connect / **Apple** | `response_mode=form_post` → **cross-site POST** | route yes, cookie **see below** |
| Custom (Keycloak, a fork) | whatever its adapter does | yes, via `custom_providers` |

The callback route accepts **GET and POST**, so a `form_post` provider is not 404'd. Nothing in the package branches on protocol — the adapter knows how to answer its own provider, and the package only supplies config.

**The cookie is the part you may have to change.** Evolution CMS ships `session.same_site = 'lax'`, and browsers default to the same. Under Lax a cookie *is* sent on a top-level GET redirect — so every OAuth 2 provider and Steam work untouched — but is deliberately **withheld on a cross-site POST**. Apple's callback therefore arrives with an empty session, HybridAuth cannot find the `state` it must check, and the visitor gets a generic "that attempt expired".

If you enable Apple, or any provider configured for `form_post`:

```env
SESSION_SAME_SITE=none
SESSION_SECURE_COOKIE=true    # None requires Secure; HTTPS only
```

The package cannot make that change for you — it is a site-wide cookie setting — so instead it names the cause in the event log rather than leaving you with "expired".

Two things that are **not** a problem, since they come up: the routes carry no manager-auth middleware (the visitor is not signed in yet — that is the point), and the widget uses no iframe and loads no third-party asset, so `X-Frame-Options: SAMEORIGIN` and a strict CSP leave it alone. The exception is [Google One Tap](widget.md#google-one-tap-and-automatic-sign-in), which is off by default.
