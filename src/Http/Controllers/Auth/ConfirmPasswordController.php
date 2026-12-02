<?php

declare(strict_types=1);

namespace Panelume\Http\Controllers\Auth;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Panelume\Panel\PanelAuthRouteRegistrar;

class ConfirmPasswordController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /** @return View */
    public function showConfirmForm()
    {
        return view('fastpanel::auth.confirm-password');
    }

    /** @return RedirectResponse */
    public function confirm(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'password' => 'required|string',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator);
        }

        $hash = $request->user()?->getAuthPassword();
        if ($hash === null || ! Hash::check($request->input('password'), $hash)) {
            return redirect()->back()
                ->withErrors(['password' => __('auth.password')]);
        }

        $request->session()->passwordConfirmed();

        return redirect()->intended(PanelAuthRouteRegistrar::currentPanelPrefix());
    }
}
