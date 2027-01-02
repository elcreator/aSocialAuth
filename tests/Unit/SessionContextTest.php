<?php

use Elcreator\aSocialAuth\Exceptions\ChallengeRequiredException;
use Elcreator\aSocialAuth\Http\Controllers\CredentialsController;
use Elcreator\aSocialAuth\Http\Controllers\SocialCallbackController;
use Elcreator\aSocialAuth\Http\Controllers\SocialLinkController;
use Elcreator\aSocialAuth\Http\Controllers\SocialLoginController;
use Elcreator\aSocialAuth\Models\RegisteredProvider;
use Elcreator\aSocialAuth\Support\EmailVerifier;
use Elcreator\aSocialAuth\Support\FlowState;
use Elcreator\aSocialAuth\Support\Identity;
use Elcreator\aSocialAuth\Support\Renderer;
use Elcreator\aSocialAuth\Support\SocialAuth;
use Elcreator\aSocialAuth\Support\UserResolver;
use Hybridauth\User\Profile;
use Illuminate\Http\Request;

beforeEach(function () {
    // HybridAuth must start its session before the test populates it.
    new \Hybridauth\Storage\Session();
    $this->previousMethod = $_SERVER['REQUEST_METHOD'] ?? null;
    $_SERVER['REQUEST_METHOD'] = 'GET';
    TestConfig::set('cms.settings.aSocialAuth.enable', true);
    TestConfig::set('cms.settings.aSocialAuth.providers.google.enabled', true);
    TestConfig::set('cms.settings.aSocialAuth.providers.google.keys', ['id' => 'test', 'secret' => 'test']);
});

afterEach(function () {
    if ($this->previousMethod === null) {
        unset($_SERVER['REQUEST_METHOD']);
    } else {
        $_SERVER['REQUEST_METHOD'] = $this->previousMethod;
    }
});

dataset('login origins', [
    'fixed web'       => ['web', 'https://example.test/manager/', 'web'],
    'fixed manager'   => ['mgr', 'https://example.test/account', 'mgr'],
    'auto web'        => ['auto', 'https://example.test/account', 'web'],
    'auto manager'    => ['auto', 'https://example.test/manager/', 'mgr'],
    'no referer'      => ['auto', '', 'web'],
    'foreign manager' => ['auto', 'https://other.test/manager/', 'web'],
]);

it('chooses the password login context independently of active sessions', function ($mode, $from, $target, $sessions) {
    TestConfig::set('cms.settings.aSocialAuth.context', $mode);
    foreach ($sessions as $context => $id) {
        $_SESSION[$context . 'Validated'] = 1;
        $_SESSION[$context . 'InternalKey'] = $id;
    }
    makeUser(['username' => 'owner', 'role' => 1]);
    $request = Request::create('/', 'POST', [
        'login'    => 'owner',
        'password' => 'test',
        'context'  => $target === 'web' ? 'mgr' : 'web',
    ]);
    $request->headers->set('referer', $from);

    (new CredentialsController())->login($request);

    expect(UserManager::lastLogin())->toMatchArray(['username' => 'owner', 'context' => $target]);
})->with('login origins')->with([
    'guest'        => [[]],
    'web only'     => [['web' => 10]],
    'manager only' => [['mgr' => 20]],
    'both'         => [['web' => 10, 'mgr' => 20]],
]);

it('keeps the social login context through callback and challenge', function ($mode, $from, $target) {
    TestConfig::set('cms.settings.aSocialAuth.context', $mode);
    $_SESSION['webValidated'] = $_SESSION['mgrValidated'] = 1;
    $_SESSION['webInternalKey'] = makeUser();
    $_SESSION['mgrInternalKey'] = makeUser(['role' => 1]);
    $id = makeUser(['role' => 1]);
    $provider = insertProvider('google');
    UserResolver::forLink($provider, makeProfile(['identifier' => 'external']), $id);

    $start = Request::create('/');
    $start->headers->set('referer', $from);
    (new SocialLoginController())($start, 'google');

    $callback = new class extends SocialCallbackController {
        protected function authenticate(RegisteredProvider $registered): Profile
        {
            return makeProfile(['identifier' => 'external']);
        }
    };
    UserManager::$throw = ChallengeRequiredException::at('/challenge');
    $callback(Request::create('/'), 'google');
    expect(SocialAuth::pendingChallenge())->toMatchArray(['context' => $target, 'user_id' => $id]);

    SocialAuth::completePendingLogin();
    expect(UserManager::lastLogin())->toMatchArray(['context' => $target, 'id' => $id]);
})->with('login origins');

it('refuses a web-only account before opening a manager session', function ($field, $value) {
    TestConfig::set('cms.settings.aSocialAuth.context', 'mgr');
    makeUser(['username' => 'member', 'email' => 'member@example.test']);
    $request = Request::create('/', 'POST', [$field => $value, 'password' => 'test']);

    (new CredentialsController())->login($request);

    expect(UserManager::$logins)->toBeEmpty();
})->with([['username', 'member'], ['email', 'member@example.test']]);

it('keeps registration on the site when the manager is open', function () {
    TestConfig::set('cms.settings.aSocialAuth.credentials.register', true);
    $_SESSION['mgrValidated'] = 1;
    $_SESSION['mgrInternalKey'] = makeUser(['role' => 1]);
    $request = Request::create('/', 'POST', [
        'email'                 => 'member@example.test',
        'password'              => 'test-password',
        'password_confirmation' => 'test-password',
    ]);

    (new CredentialsController())->register($request);

    expect(UserManager::lastLogin())->toMatchArray(['context' => 'web']);
});

it('links and unlinks only in the requested session', function ($mode, $from, $target) {
    TestConfig::set('cms.settings.aSocialAuth.context', $mode);
    TestConfig::set('cms.settings.aSocialAuth.linking.allow_unlink_last', true);
    $provider = insertProvider('google');
    $users = ['web' => makeUser(), 'mgr' => makeUser(['role' => 1])];
    foreach ($users as $context => $id) {
        $_SESSION[$context . 'Validated'] = 1;
        $_SESSION[$context . 'InternalKey'] = $id;
    }

    $params = ['_asa_account' => Identity::accountReference($target, $users[$target])];
    $controller = new SocialLinkController();
    $start = Request::create('/', 'GET', $params);
    $start->headers->set('referer', $from);
    $controller->start($start, 'google');
    expect(FlowState::consume('google'))->toMatchArray(['user_id' => $users[$target], 'context' => $target]);

    foreach ($users as $context => $id) {
        UserResolver::forLink($provider, makeProfile(['identifier' => $context]), $id);
    }
    $unlink = Request::create('/', 'POST', $params);
    $unlink->headers->set('referer', $from);
    $controller->unlink($unlink, 'google');

    expect(Identity::linkedSlugs($users[$target]))->toBeEmpty()
        ->and(Identity::linkedSlugs($users[$target === 'web' ? 'mgr' : 'web']))->toBe(['google']);
})->with('login origins');

it('shows identities for the configured session or the page rendering the widget', function ($mode, $page, $target) {
    TestConfig::set('cms.settings.aSocialAuth.context', $mode);
    evo()->context = $page;
    $provider = insertProvider('google');
    foreach (['web', 'mgr'] as $context) {
        $id = makeUser();
        $_SESSION[$context . 'Validated'] = 1;
        $_SESSION[$context . 'InternalKey'] = $id;
        UserResolver::forLink($provider, makeProfile(['identifier' => $context]), $id);
    }

    $widget = new class extends Renderer {
        protected static function render(string $view, array $data): string
        {
            return $data['accounts']->first()->provider_user_id;
        }
    };
    expect($widget::identitiesWidget())->toBe($target);

    unset($_SESSION[$target . 'Validated']);
    expect($widget::identitiesWidget())->toBe('');
    $request = Request::create('/');
    $request->headers->set('referer', 'https://example.test/' . ($page === 'mgr' ? 'manager/' : 'account'));
    (new SocialLinkController())->start($request, 'google');
    expect(FlowState::consume('google'))->toBeNull();
})->with([['web', 'mgr', 'web'], ['mgr', 'web', 'mgr'], ['auto', 'web', 'web'], ['auto', 'mgr', 'mgr']]);

it('uses the rendered account for email changes without a referer', function () {
    TestConfig::set('cms.settings.aSocialAuth.context', 'auto');
    $_SESSION['webValidated'] = $_SESSION['mgrValidated'] = 1;
    $web = $_SESSION['webInternalKey'] = makeUser();
    $mgr = $_SESSION['mgrInternalKey'] = makeUser(['role' => 1]);
    $params = ['_asa_account' => Identity::accountReference('mgr', $mgr)];
    $controller = new CredentialsController();

    $controller->email(Request::create('/', 'POST', $params + ['email' => 'owner@example.test']));

    expect(EmailVerifier::pendingFor($web))->toBeNull()
        ->and(EmailVerifier::pendingFor($mgr)->email)->toBe('owner@example.test');

    $controller->email(Request::create('/', 'POST', $params + ['cancel' => 1]));
    expect(EmailVerifier::pendingFor($mgr))->toBeNull();
});

it('refuses stale, unknown or ambiguous forms before changing either account', function () {
    TestConfig::set('cms.settings.aSocialAuth.context', 'auto');
    TestConfig::set('cms.settings.aSocialAuth.linking.allow_unlink_last', true);
    $_SESSION['webValidated'] = $_SESSION['mgrValidated'] = 1;
    $_SESSION['webInternalKey'] = makeUser();
    $stale = Identity::accountReference('web', $_SESSION['webInternalKey']);
    $web = $_SESSION['webInternalKey'] = makeUser();
    $mgr = $_SESSION['mgrInternalKey'] = makeUser(['role' => 1]);
    $provider = insertProvider('google');
    UserResolver::forLink($provider, makeProfile(['identifier' => 'member']), $web);
    UserResolver::forLink($provider, makeProfile(['identifier' => 'owner']), $mgr);

    $controller = new SocialLinkController();
    foreach ([[], ['_asa_account' => $stale], ['_asa_account' => 'mgr']] as $input) {
        $controller->start(Request::create('/', 'GET', $input), 'google');
        expect(FlowState::consume('google'))->toBeNull();
        $controller->unlink(Request::create('/', 'POST', $input), 'google');
        expect(Identity::linkedSlugs($web))->toBe(['google'])
            ->and(Identity::linkedSlugs($mgr))->toBe(['google']);
    }
});

it('accepts unambiguous custom forms and respects a fixed context', function () {
    $_SESSION['webValidated'] = $_SESSION['mgrValidated'] = 1;
    $_SESSION['webInternalKey'] = 10;
    $_SESSION['mgrInternalKey'] = 20;
    $manager = Identity::accountReference('mgr', 20);

    expect(Identity::accountForAction('web', null))->toBe(['web', 10])
        ->and(Identity::accountForAction('web', $manager))->toBe(['web', null]);

    TestConfig::set('cms.settings.aSocialAuth.context', 'auto');
    unset($_SESSION['webValidated']);
    expect(Identity::accountForAction('mgr', null))->toBe(['mgr', 20])
        ->and(Identity::accountForAction('web', null))->toBe(['web', null]);
});
