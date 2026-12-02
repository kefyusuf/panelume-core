<?php

declare(strict_types=1);

namespace Panelume\Http\Controllers\Auth;

use Illuminate\Auth\Events\Registered;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Panelume\Notifications\PanelVerificationContext;
use Panelume\Panel\PanelAuthRouteRegistrar;

class RegisterController extends Controller
{
    public function __construct()
    {
        $this->middleware('guest');
    }

    /** @return View */
    public function showRegistrationForm()
    {
        return view('fastpanel::auth.register');
    }

    /** @return RedirectResponse */
    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:'.$this->userTable().',email',
            'password' => 'required|string|min:8|confirmed',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput($request->except('password', 'password_confirmation'));
        }

        $user = $this->createUser($request->all());

        $verification = app(PanelVerificationContext::class);
        $verification->publish(
            PanelAuthRouteRegistrar::currentPanelId(),
            PanelAuthRouteRegistrar::currentRouteName('verification.verify'),
        );
        try {
            event(new Registered($user));
        } finally {
            $verification->clear();
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(PanelAuthRouteRegistrar::currentPanelPrefix());
    }

    /** @return Authenticatable */
    protected function createUser(array $data)
    {
        $model = $this->userModel();

        return $model::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ]);
    }

    protected function userModel(): string
    {
        return PanelAuthRouteRegistrar::currentUserModel();
    }

    protected function userTable(): string
    {
        $model = $this->userModel();

        return (new $model)->getTable();
    }
}
