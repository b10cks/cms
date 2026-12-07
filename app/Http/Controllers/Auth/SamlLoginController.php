<?php

namespace App\Http\Controllers\Auth;

use App\Models\Management\Team;
use App\Models\Management\TeamSamlProvider;
use App\Services\Auth\SamlLoginService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class SamlLoginController extends AuthController
{
    private const string RETURN_TO = 'auth.saml.return_to.';

    private const string REQUEST_ID = 'auth.saml.request_id.';

    public function __construct(private readonly SamlLoginService $samlLoginService) {}

    public function redirect(Request $request, Team $team): RedirectResponse
    {
        $provider = $this->enabledProvider($team);

        $returnTo = $this->safeReturnPath($request->query('return'));
        $request->session()->put(self::RETURN_TO.$provider->id, $returnTo);

        $auth = $this->samlLoginService->authFor($provider);
        $redirectUrl = $auth->login(null, [], false, false, true);
        $request->session()->put(self::REQUEST_ID.$provider->id, $auth->getLastRequestID());

        return redirect()->away($redirectUrl);
    }

    public function acs(Request $request, Team $team): RedirectResponse
    {
        $provider = $this->enabledProvider($team);

        return $this->withSuperglobals(
            post: ['SAMLResponse' => $request->input('SAMLResponse'), 'RelayState' => $request->input('RelayState')],
            get: [],
            callback: fn (): RedirectResponse => $this->consumeResponse($request, $team, $provider),
        );
    }

    private function consumeResponse(Request $request, Team $team, TeamSamlProvider $provider): RedirectResponse
    {
        $returnTo = $this->safeReturnPath($request->session()->pull(self::RETURN_TO.$provider->id));
        $requestId = $request->session()->pull(self::REQUEST_ID.$provider->id);

        try {
            // Only answers to a login this session started. Without a request
            // id OneLogin skips InResponseTo, so a captured response could be
            // replayed, or posted through someone else's browser.
            if (! is_string($requestId) || $requestId === '') {
                throw ValidationException::withMessages([
                    'saml' => ['This SAML response does not answer a sign-in started here.'],
                ]);
            }

            $auth = $this->samlLoginService->authFor($provider);
            $user = $this->samlLoginService->completeLogin($provider, $auth, $requestId);

            // The IdP proves who the user is to this team, but the account
            // reaches every other team the user belongs to as well. Its own
            // second factor still applies, as it does for social logins.
            if ($user->hasEnabledTwoFactor()) {
                $request->session()->put(self::PENDING_2FA_USER_ID, $user->id);

                return redirect()->to($this->loginPath([
                    'social_2fa' => '1',
                    'return' => $returnTo,
                ]));
            }

            Auth::guard('web')->login($user);
            $this->updateUserLogin($user);
            $request->session()->regenerate();

            return redirect()->to($returnTo);
        } catch (ValidationException $exception) {
            Log::info('SAML login validation failed', [
                'team_id' => $team->id,
                'errors' => $exception->errors(),
            ]);
        } catch (\Throwable $exception) {
            Log::warning('SAML login failed', [
                'team_id' => $team->id,
                'error' => $exception->getMessage(),
            ]);
        }

        return redirect()->to($this->loginPath([
            'saml_error' => '1',
            'team_id' => $team->id,
            'return' => $returnTo,
        ]));
    }

    public function sls(Request $request, Team $team): RedirectResponse
    {
        $provider = $this->enabledProvider($team);

        return $this->withSuperglobals(
            post: [],
            get: [
                'SAMLRequest' => $request->query('SAMLRequest'),
                'SAMLResponse' => $request->query('SAMLResponse'),
                'RelayState' => $request->query('RelayState'),
                'SigAlg' => $request->query('SigAlg'),
                'Signature' => $request->query('Signature'),
            ],
            callback: fn (): RedirectResponse => $this->processLogout($request, $team, $provider),
        );
    }

    private function processLogout(Request $request, Team $team, TeamSamlProvider $provider): RedirectResponse
    {
        // The library checks a signature only when one is sent, unless the
        // provider demands signed messages. Without this an unsigned request
        // naming the IdP would end the session of whoever opens the link.
        if (! $request->filled('Signature')) {
            Log::warning('SAML logout rejected', ['team_id' => $team->id, 'errors' => ['unsigned message']]);

            return redirect()->to('/login');
        }

        try {
            $auth = $this->samlLoginService->authFor($provider);
            $redirectUrl = $auth->processSLO(false, null, true, function (): void {
                Auth::guard('web')->logout();
            }, true);

            // OneLogin reports a bad signature or a failed logout through
            // getErrors() rather than throwing. Only a valid message may end
            // the session, or any link to this URL would log people out.
            if ($auth->getErrors() === []) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return is_string($redirectUrl) && $redirectUrl !== ''
                    ? redirect()->away($redirectUrl)
                    : redirect()->to('/login');
            }

            Log::warning('SAML logout rejected', [
                'team_id' => $team->id,
                'errors' => $auth->getErrors(),
            ]);
        } catch (\Throwable $exception) {
            Log::warning('SAML logout failed', [
                'team_id' => $team->id,
                'error' => $exception->getMessage(),
            ]);
        }

        return redirect()->to('/login');
    }

    public function metadata(Team $team): Response
    {
        $provider = $team->samlProvider()->firstOrFail();
        $metadata = $this->samlLoginService->metadataFor($provider);

        return response($metadata, 200, ['Content-Type' => 'application/samlmetadata+xml']);
    }

    /**
     * OneLogin reads the SAML message from the superglobals. Octane keeps
     * those between requests in a worker, so they hold it for this call only.
     */
    private function withSuperglobals(array $post, array $get, \Closure $callback): RedirectResponse
    {
        [$previousPost, $previousGet] = [$_POST, $_GET];
        $_POST = [...$_POST, ...$post];
        $_GET = [...$_GET, ...$get];

        try {
            return $callback();
        } finally {
            $_POST = $previousPost;
            $_GET = $previousGet;
        }
    }

    private function enabledProvider(Team $team): TeamSamlProvider
    {
        /** @var TeamSamlProvider $provider */
        $provider = $team->samlProvider()
            ->where('enabled', true)
            ->firstOrFail();

        return $provider;
    }

    private function loginPath(array $query): string
    {
        return '/login?'.http_build_query(array_filter($query));
    }
}
