<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Auth\Events\PasswordReset;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class ResetPasswordController extends Controller
{
    public function reset(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => 'required|confirmed|min:8',
        ]);

        $user = User::where('email_lookup', User::emailLookupFor((string) $request->input('email')))->first();
        if ($user) {
            if (!$user->isAdmin()) {
                return back()->withErrors([
                    'email' => 'Please contact an administrator to set or reset your password.',
                ]);
            }

            $password = (string) $request->input('password');
            $emailMatches = $user->email
                && mb_strtolower($password) === mb_strtolower((string) $user->email);
            $mobileMatches = $user->mobile_number
                && hash_equals((string) $user->mobile_number, $password);

            if ($emailMatches || $mobileMatches) {
                throw ValidationException::withMessages([
                    'password' => 'Your new password cannot be the same as your email or mobile number.',
                ]);
            }
        }

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user, $password) {
                if (!$user->isAdmin()) {
                    throw ValidationException::withMessages([
                        'email' => 'Please contact an administrator to set or reset your password.',
                    ]);
                }

                $user->forceFill([
                    'password' => Hash::make($password),
                    'must_change_password' => false,
                ])->setRememberToken(Str::random(60));

                $user->save();

                event(new PasswordReset($user));
            }
        );

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', __($status))
            : back()->withErrors(['email' => [__($status)]]);
    }
}
