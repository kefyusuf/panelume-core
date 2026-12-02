<?php

declare(strict_types=1);

namespace Panelume\Http\Controllers\Auth;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Panelume\Panel\PanelAuthRouteRegistrar;

class LoginController extends Controller
{
    public function __construct()
    {
        $this->middleware('guest')->except('logout');
    }

    /** @return View */
    public function showLoginForm()
    {
        return view('fastpanel::auth.login');
    }

    /** @return RedirectResponse */
    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput($request->except('password'));
        }

        $credentials = $request->only('email', 'password');
        $remember = $request->boolean('remember');

        if (Auth::attempt($credentials, $remember)) {
            $request->session()->regenerate();

            if (Auth::user() instanceof MustVerifyEmail && !Auth::user()->hasVerifiedEmail()) {
                return redirect()->route(PanelAuthRouteRegistrar::currentRouteName('verification.notice'));
            }

            return redirect()->intended(PanelAuthRouteRegistrar::currentPanelPrefix().'/dashboard');
        }

        return redirect()->back()
            ->withErrors(['email' => __('auth.failed')])
            ->withInput($request->except('password'));
    }

    /** @return RedirectResponse */
    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route(PanelAuthRouteRegistrar::currentRouteName('login'));
    }
}
