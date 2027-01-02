<?php

namespace Elcreator\aSocialAuth\Http\Controllers;

use Elcreator\aSocialAuth\Support\Config;
use Elcreator\aSocialAuth\Support\FlowState;
use Elcreator\aSocialAuth\Support\HybridAuthManager;
use Elcreator\aSocialAuth\Support\Log;
use Illuminate\Http\Request;

/**
 * Step one: send the visitor to the provider.
 *
 * Route: GET {prefix}/{provider}
 */
class SocialLoginController extends SocialController
{
    /**
     * Save the initiating context before leaving for the provider.
     */
    public function __invoke(Request $request, string $provider)
    {
        $registered = $this->provider($provider);
        $context    = $this->context($request);

        FlowState::start(
            $registered->slug,
            FlowState::INTENT_LOGIN,
            $context,
            $this->returnPath($request)
        );

        try {
            $url = HybridAuthManager::begin(HybridAuthManager::adapterFor($registered));
        } catch (\Throwable $e) {
            Log::error("Social login initiation failed for '{$registered->slug}': " . $e->getMessage());
            FlowState::clear();

            return $this->fail(__('aSocialAuth::login.error_generic'), $context);
        }

        // No URL means a valid token was already in the session, in which case
        // the callback endpoint is where the profile gets processed.
        return redirect()->away($url ?? Config::buildCallbackUrl($registered->slug));
    }
}
