# Events

| Event | Fired when |
|---|---|
| `OnSocialAuthLogin` | a social sign-in completed — `provider`, `provider_user_id`, `user_id`, `context`, `created`, `ip`, `user_agent` |
| `OnSocialAuthLink` | an identity was connected to an account |
| `OnSocialAuthUnlink` | an identity was disconnected |

```php
Event::listen('evolution.OnSocialAuthLogin', function (array $params) {
    // $params['user_id'], $params['provider'], $params['created'], …
});
```

[![Events in the event log](https://raw.githubusercontent.com/elcreator/videoassets/main/aSocial/12-events-and-event-log.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aSocial/12-events-and-event-log.mp4)
