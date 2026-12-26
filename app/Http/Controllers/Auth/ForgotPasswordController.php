<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;

class ForgotPasswordController extends Controller
{
    public function __construct()
    {
        $this->middleware('guest');
    }

    /**
     * Answers the same for every address, so the form cannot tell who has an
     * account. An unknown address and a throttled one get no mail.
     */
    public function __invoke(Request $request)
    {
        $request->validate(['email' => 'required|email:rfc,filter']);

        Password::sendResetLink($request->only('email'));

        return response()->json(['message' => __(Password::RESET_LINK_SENT)]);
    }
}
