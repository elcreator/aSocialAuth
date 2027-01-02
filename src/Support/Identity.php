<?php

namespace Elcreator\aSocialAuth\Support;

use Elcreator\aSocialAuth\Models\RegisteredProvider;
use Elcreator\aSocialAuth\Models\SocialAccount;
use Illuminate\Support\Collection;

/**
 * Who the visitor currently is, and which provider identities they own.
 *
 * Evolution CMS keeps its two sessions side by side — `mgrValidated` /
 * `mgrInternalKey` for the manager, `webValidated` / `webInternalKey` for the
 * front end — and a visitor can legitimately hold both at once. Everything here
 * is therefore asked per context rather than globally.
 */
class Identity
{
    private const ACCOUNT_REFS = 'asocialauth_accounts';

    /**
     * The logged-in user id for a context, or null when there is no session.
     */
    public static function currentUserId(string $context): ?int
    {
        if (!isset($_SESSION) || !is_array($_SESSION)) {
            return null;
        }

        if (empty($_SESSION[$context . 'Validated'])) {
            return null;
        }

        $id = (int) ($_SESSION[$context . 'InternalKey'] ?? 0);

        return $id > 0 ? $id : null;
    }

    /**
     * Remember which session rendered an account form. Keep one reference per
     * side so opening another tab does not invalidate the first one.
     *
     * @since 0.4.0
     */
    public static function accountReference(string $context, int $userId): string
    {
        $entry = $_SESSION[self::ACCOUNT_REFS][$context] ?? null;

        if (($entry['user_id'] ?? null) !== $userId) {
            $entry = ['user_id' => $userId, 'reference' => bin2hex(random_bytes(16))];
            $_SESSION[self::ACCOUNT_REFS][$context] = $entry;
        }

        return $entry['reference'];
    }

    /**
     * Match a widget action to the same signed-in account, even when the
     * browser omits the referer. A stale form must never select a new user.
     *
     * @return array{string, ?int} context and user, or null for a refused action
     * @since 0.4.0
     */
    public static function accountForAction(string $context, mixed $reference): array
    {
        $auto = Config::configuredContext() === Config::CONTEXT_AUTO;

        if ($reference === null) {
            // Custom templates may predate the reference. In auto mode two
            // active sessions make an unbound account action ambiguous.
            if ($auto && static::currentUserId(Config::CONTEXT_WEB) && static::currentUserId(Config::CONTEXT_MGR)) {
                return [$context, null];
            }

            return [$context, static::currentUserId($context)];
        }

        $contexts = $auto ? [Config::CONTEXT_WEB, Config::CONTEXT_MGR] : [$context];
        foreach ($contexts as $side) {
            $entry = $_SESSION[self::ACCOUNT_REFS][$side] ?? null;
            $userId = static::currentUserId($side);

            if ($userId !== null && ($entry['user_id'] ?? null) === $userId
                && is_string($reference) && hash_equals($entry['reference'], $reference)) {
                return [$side, $userId];
            }
        }

        return [$context, null];
    }

    /**
     * The user id in whichever context has a session, manager first.
     *
     * Use this to suppress a sign-in prompt when either session is active.
     * Account actions must use currentUserId() with their own context.
     */
    public static function anyCurrentUserId(): ?int
    {
        return static::currentUserId(Config::CONTEXT_MGR)
            ?? static::currentUserId(Config::CONTEXT_WEB);
    }

    /**
     * The context the current session belongs to, or null when signed out.
     */
    public static function currentContext(): ?string
    {
        if (static::currentUserId(Config::CONTEXT_MGR) !== null) {
            return Config::CONTEXT_MGR;
        }

        if (static::currentUserId(Config::CONTEXT_WEB) !== null) {
            return Config::CONTEXT_WEB;
        }

        return null;
    }

    /**
     * Every provider identity linked to a user.
     *
     * @return Collection<int, SocialAccount>
     */
    public static function linkedAccounts(int $userId): Collection
    {
        try {
            return SocialAccount::forUser($userId);
        } catch (\Throwable $e) {
            Log::warning('Failed to load linked social accounts: ' . $e->getMessage());

            return new Collection();
        }
    }

    /**
     * The slugs a user has already linked, for hiding "connect" buttons that
     * would only lead to "already linked".
     *
     * @return string[]
     */
    public static function linkedSlugs(int $userId): array
    {
        return static::linkedAccounts($userId)
            ->map(static fn (SocialAccount $account) => $account->provider?->slug)
            ->filter()
            ->values()
            ->all();
    }

    /**
     * Providers on offer that this user has not linked yet.
     *
     * @return Collection<int, RegisteredProvider>
     */
    public static function connectableProviders(int $userId): Collection
    {
        $linked = static::linkedSlugs($userId);

        return ProviderRegistry::enabled()->reject(
            static fn (RegisteredProvider $provider) => in_array($provider->slug, $linked, true)
        )->values();
    }

    /**
     * Whether removing this identity would leave the user with none.
     */
    public static function isLastIdentity(int $userId): bool
    {
        try {
            return SocialAccount::countForUser($userId) <= 1;
        } catch (\Throwable $e) {
            // If we cannot tell, assume it is the last one: refusing to unlink is
            // recoverable, locking someone out of their own account is not.
            return true;
        }
    }
}
