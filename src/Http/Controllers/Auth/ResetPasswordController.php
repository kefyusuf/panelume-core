<?php

declare(strict_types=1);

namespace Panelume\Http\Controllers\Auth;

use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Panelume\Panel\PanelAuthRouteRegistrar;

class ResetPasswordController extends Controller
{
    public function __construct()
    {
        $this->middleware('guest');
    }

    /**
     * @param  string  $token
     * @return View
     */
    public function showResetForm($token)
    {
        return view('fastpanel::auth.reset-password', [
            'token' => $token,
            'email' => request('email'),
        ]);
    }

    /** @return RedirectResponse */
    public function reset(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'token' => 'required',
            'email' => 'required|email',
            'password' => 'required|string|min:8|confirmed',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput($request->except('password', 'password_confirmation'));
        }

        $response = Password::broker(PanelAuthRouteRegistrar::currentPasswordBroker())->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user, $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                ])->setRememberToken(Str::random(60));

                $user->save();

                event(new PasswordReset($user));
            }
        );

        if ($response === Password::PASSWORD_RESET) {
            return redirect()->route(PanelAuthRouteRegistrar::currentRouteName('login'))->with('status', __($response));
        }

        return redirect()->back()
            ->withErrors(['email' => [__($response)]])
            ->withInput($request->except('password', 'password_confirmation'));
    }
}
