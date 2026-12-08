# Login pipeline

Evolution CMS 3.5 made the login flow chainable: ordered pipes under `cms.auth.pipeline` run around every way into a session. This package goes **through** that pipeline, not around it — `SocialAuth::signIn()` calls `\UserManager::loginById()`, so a second factor configured under `'*'` covers social sign-ins too. Enabling social login is not a way to bypass 2FA.

Attempts are tagged so a pipe can tell them apart:

| Key | Value |
|---|---|
| `social` | `true` for a provider callback, `false` for a credential form |
| `social_provider` | the provider slug |
| `social_provider_user_id` | the opaque provider identifier |

## Captcha

A captcha on an OAuth callback is meaningless — the provider already did the human check, and there is no form to render a challenge into. Skip it:

```php
public function handle(LoginAttempt $attempt, Closure $next)
{
    if ($attempt->get('social')) {
        return $next($attempt);
    }

    return $this->verifyCaptcha($attempt) ? $next($attempt) : throw new ServiceActionException('…');
}
```

## TOTP and other interactive challenges

A second-factor pipe has a real problem with social login: a password attempt arrives as a POST it can read a code from, but an OAuth callback is a GET from a third party. Throwing a plain refusal there breaks social sign-in for every account with 2FA on.

Throw `ChallengeRequiredException` instead. The callback parks the resolved identity, redirects to the page you name, and that page finishes the job:

```php
// in your pipe
if ($attempt->get('social') && $attempt->get('totp') === null) {
    throw ChallengeRequiredException::at('/two-factor', 'totp');
}

// on /two-factor
$destination = SocialAuth::completePendingLogin(['totp' => $_POST['code']]);
header('Location: ' . $destination);
```

Nothing is signed in while a challenge is outstanding: `PendingLogin` holds a user id and expires in ten minutes, and the session is written only when the retried pipeline runs to completion.

[![Two-step verification challenge](https://raw.githubusercontent.com/elcreator/videoassets/main/aSocial/11-two-factor-challenge.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aSocial/11-two-factor-challenge.mp4)
