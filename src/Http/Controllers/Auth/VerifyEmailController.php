<?php

declare(strict_types=1);

namespace Panelume\Http\Controllers\Auth;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\Events\Verified;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Panelume\Notifications\PanelVerifyEmail;
use Panelume\Panel\PanelAuthRouteRegistrar;
use Panelume\Panel\PanelConfigurationException;

class VerifyEmailController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth')->except('showNotice');
        $this->middleware('signed')->only('verify');
        $this->middleware('throttle:6,1')->only('verify', 'resend');
    }

    /** @return View|RedirectResponse */
    public function showNotice()
    {
        if (auth()->check() && auth()->user() instanceof MustVerifyEmail && auth()->user()->hasVerifiedEmail()) {
            return redirect()->intended(PanelAuthRouteRegistrar::currentPanelPrefix());
        }

        if (!auth()->check()) {
            return redirect()->route(PanelAuthRouteRegistrar::currentRouteName('login'));
        }

        return view('fastpanel::auth.verify-email');
    }

    /** @return RedirectResponse */
    public function verify(Request $request)
    {
        $user = $request->user();

        if (! $user instanceof MustVerifyEmail || ! hash_equals((string) $request->route('id'), (string) $user->getKey())) {
            throw new AuthorizationException('Invalid verification link.');
        }

        if (!hash_equals((string) $request->route('hash'), sha1($user->getEmailForVerification()))) {
            throw new AuthorizationException('Invalid verification link.');
        }

        if ($user->hasVerifiedEmail()) {
            return redirect()->intended(PanelAuthRouteRegistrar::currentPanelPrefix().'?verified=1');
        }

        if ($user->markEmailAsVerified()) {
            event(new Verified($user));
        }

        return redirect()->intended(PanelAuthRouteRegistrar::currentPanelPrefix().'?verified=1');
    }

    /** @return RedirectResponse */
    public function resend(Request $request)
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->intended(PanelAuthRouteRegistrar::currentPanelPrefix());
        }

        $user = $request->user();
        if (! method_exists($user, 'notify')) {
            throw new PanelConfigurationException('Panelume verification users must support notifications.');
        }
        $user->notify(new PanelVerifyEmail(
            PanelAuthRouteRegistrar::currentPanelId(),
            PanelAuthRouteRegistrar::currentRouteName('verification.verify'),
        ));

        return back()->with('status', 'verification-link-sent');
    }
}
