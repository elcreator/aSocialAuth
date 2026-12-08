# Database

Two tables. No column is ever added to `users`.

**`social_providers`** — one row per network on offer, synced from config. Metadata only; **credentials stay in config and are never written here**, because a database dump is a routine artefact and OAuth secrets have no business travelling with it.

| Column | Notes |
|---|---|
| `slug` | `google`, `telegram`, … — also the URL segment |
| `adapter` | HybridAuth class name, or a FQCN for a custom adapter |
| `label`, `enabled`, `sort`, `icon` | presentation |

**`social_accounts`** — one row per identity.

| Column | Notes |
|---|---|
| `provider_id` | → `social_providers.id` |
| `provider_user_id` | opaque, kept as a string (Facebook ids exceed PHP's int range) |
| `user_id` | → `users.id` |
| `email`, `name`, `avatar`, `email_verified` | cached, refreshed on each sign-in |
| `last_login_at` | |

Unique on `(provider_id, provider_user_id)`, so an identity belongs to exactly one local user.

> Upgrading from the first release, which stored the provider as a varchar? The migration registers every slug already present (disabled), repoints the rows, and drops the old column. Nothing is lost.
