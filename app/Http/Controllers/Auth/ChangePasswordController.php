<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ChangePasswordController extends Controller
{
    public function show(Request $request)
    {
        return view('auth.change-password', ['user' => $request->user()]);
    }

    public function update(Request $request)
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = $request->user();
        $password = $validated['password'];
        $emailMatches = $user->email
            && mb_strtolower($password) === mb_strtolower((string) $user->email);
        $mobileMatches = $user->mobile_number
            && hash_equals((string) $user->mobile_number, $password);

        if ($emailMatches || $mobileMatches) {
            throw ValidationException::withMessages([
                'password' => 'Your new password cannot be the same as your email or mobile number.',
            ]);
        }

        $user->password = $password;
        $user->must_change_password = false;
        $user->save();

        $request->session()->regenerate();

        if ($user->isAdmin()) {
            return redirect()->route('admin.branch.select')
                ->with('success', 'Password updated successfully.');
        }

        return redirect()->route('admin.index')
            ->with('success', 'Password updated successfully.');
    }
}
