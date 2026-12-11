<?php

declare(strict_types=1);

namespace Panelume\Http\Controllers\Auth;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Panelume\Notifications\PanelResetPassword;
use Panelume\Panel\PanelAuthRouteRegistrar;
use Panelume\Panel\PanelConfigurationException;

class ForgotPasswordController extends Controller
{
    public function __construct()
    {
        $this->middleware('guest');
    }

    /** @return View */
    public function showLinkRequestForm()
    {
        return view('fastpanel::auth.forgot-password');
    }

    /** @return RedirectResponse */
    public function sendResetLinkEmail(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $broker = PanelAuthRouteRegistrar::currentPasswordBroker();
        $panelId = PanelAuthRouteRegistrar::currentPanelId();
        $routeName = PanelAuthRouteRegistrar::currentRouteName('password.reset');
        Password::broker($broker)->sendResetLink(
            $request->only('email'),
            static function (object $user, string $token) use ($broker, $panelId, $routeName): void {
                if (! method_exists($user, 'notify')) {
                    throw new PanelConfigurationException('Panelume password users must support notifications.');
                }

                $user->notify(new PanelResetPassword($token, $panelId, $routeName, $broker));
            },
        );

        return redirect()->back()->with(
            'status',
            __('If an account exists for that email address, we will send a password reset link.'),
        );
    }
}
