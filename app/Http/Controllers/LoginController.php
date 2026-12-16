<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AttendanceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;

class LoginController extends Controller
{
    public function showLoginForm(Request $request)
    {
        $type = $request->get('type', 'staff'); // 'staff' or 'admin'
        return view('auth.login', compact('type'));
    }

    public function login(Request $request, AttendanceService $attendanceService)
    {
        $identifier = trim((string) $request->input('identifier', ''));
        $rules = [
            'identifier' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
            'attendance_latitude' => 'nullable|numeric|between:-90,90',
            'attendance_longitude' => 'nullable|numeric|between:-180,180',
            'attendance_location_address' => 'nullable|string|max:500',
            'attendance_location_missing' => 'nullable|boolean',
            'attendance_location_status' => 'nullable|string|max:50',
            'attendance_captured_at' => 'nullable|date',
            'attendance_offline_records' => 'nullable|string',
        ];

        if (str_contains($identifier, '@')) {
            $rules['identifier'][] = 'email';
            $request->validate($rules, [
                'identifier.email' => 'Enter a valid email address.',
                'identifier.required' => 'Enter your email address or 11-digit mobile number.',
            ]);
            $credentials = [
                'email_lookup' => User::emailLookupFor($identifier),
                'password' => $request->input('password'),
            ];
        } else {
            $rules['identifier'][] = 'regex:/^[0-9]{11}$/';
            $request->validate($rules, [
                'identifier.regex' => 'Enter a mobile number with exactly 11 digits (numbers only).',
                'identifier.required' => 'Enter your email address or 11-digit mobile number.',
            ]);
            $credentials = [
                'mobile_number' => $identifier,
                'password' => $request->input('password'),
            ];
        }

        $throttleKey = 'login:' . hash('sha256', mb_strtolower($identifier) . '|' . (string) $request->ip());
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return back()->withErrors([
                'identifier' => "Too many login attempts. Try again in {$seconds} seconds.",
            ])->onlyInput('identifier');
        }

        if (Auth::attempt($credentials, true)) {
            RateLimiter::clear($throttleKey);
            $request->session()->regenerate();

            $user = auth()->user();

            // ✅ Set the branch session IMMEDIATELY so hasPermission() works correctly
            // for ALL branches (Lahore & Faisalabad) before any permission checks run.
            session(['current_branch_id' => $user->branch_id ?? 1]);

            // Sync any offline attendance records captured before internet returned
            if ($request->filled('attendance_offline_records')) {
                $offlineRecords = json_decode((string) $request->input('attendance_offline_records'), true);
                if (is_array($offlineRecords)) {
                    foreach ($offlineRecords as $record) {
                        if (!is_array($record) || empty($record['captured_at'])) {
                            continue;
                        }
                        if (!empty($record['email']) && strcasecmp((string) $record['email'], (string) $user->email) !== 0) {
                            continue;
                        }
                        $attendanceService->recordLoginAttendance($user, $record, true);
                    }
                }
            }

            // Automatically mark today's attendance on first login of the day
            $attendanceService->recordLoginAttendance($user, [
                'latitude' => $request->input('attendance_latitude'),
                'longitude' => $request->input('attendance_longitude'),
                'location_address' => $request->input('attendance_location_address'),
                'location_missing' => $request->input('attendance_location_missing'),
                'location_status' => $request->input('attendance_location_status'),
                'captured_at' => $request->input('attendance_captured_at'),
            ], false);

            if ($user->must_change_password) {
                return redirect()->route('password.change');
            }

            // 2FA logic removed as requested

            if ($user->role === 'admin' || $user->email === 'safullahzafar@gmail.com') {
                return redirect()->route('admin.branch.select');
            }

            // Everyone else (Staff/Generic Roles) goes to their allowed dashboard
            if ($user->hasPermission('pos', 'access')) {
                return redirect()->route('pos.index')->with('success', 'Logged in successfully.');
            } elseif ($user->hasPermission('payment', 'access')) {
                return redirect()->route('pos.payment')->with('success', 'Logged in successfully.');
            } elseif ($user->hasPermission('pos_review', 'access')) {
                return redirect()->route('pos-review.index')->with('success', 'Logged in successfully.');
            } elseif ($user->hasPermission('dashboard', 'view')) {
                return redirect()->route('admin.index')->with('success', 'Logged in successfully.');
            } elseif ($user->hasPermission('appointments', 'view')) {
                return redirect()->route('appointments.index')->with('success', 'Logged in successfully.');
            } elseif ($user->hasPermission('reconciliation', 'access')) {
                return redirect()->route('reconciliation.index')->with('success', 'Logged in successfully.');
            } elseif ($user->hasPermission('sales', 'view')) {
                return redirect()->route('invoices.index')->with('success', 'Logged in successfully.');
            } elseif ($user->hasPermission('expenses', 'create')) {
                return redirect()->route('expenses.create')->with('success', 'Logged in successfully.');
            } elseif ($user->hasPermission('inventory', 'view')) {
                return redirect()->route('products.index')->with('success', 'Logged in successfully.');
            } elseif ($user->hasPermission('purchases', 'view')) {
                return redirect()->route('purchases.index')->with('success', 'Logged in successfully.');
            } elseif ($user->hasPermission('history', 'access')) {
                return redirect()->route('invoices.index')->with('success', 'Logged in successfully.');
            } elseif ($user->hasPermission('customers', 'view')) {
                return redirect()->route('customers.index')->with('success', 'Logged in successfully.');
            } elseif ($user->hasPermission('suppliers', 'view')) {
                return redirect()->route('suppliers.index')->with('success', 'Logged in successfully.');
            } elseif ($user->hasPermission('expenses', 'view')) {
                return redirect()->route('reconciliation.index')->with('success', 'Logged in successfully.');
            } elseif ($user->hasPermission('reports', 'view')) {
                return redirect()->route('reports.index')->with('success', 'Logged in successfully.');
            } elseif ($user->hasPermission('staff', 'view')) {
                return redirect()->route('staff.index')->with('success', 'Logged in successfully.');
            } elseif ($user->hasPermission('staff', 'attendance')) {
                return redirect()->route('staff.attendance-all')->with('success', 'Logged in successfully.');
            } elseif ($user->hasPermission('business', 'view')) {
                return redirect()->route('business-settings.index')->with('success', 'Logged in successfully.');
            }

            // Absolute fallback gracefully logs them out if they have zero business settings permissions.
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect('login')->withErrors(['identifier' => 'Your account has not been assigned any modules yet. Please contact the administrator.']);
        }

        RateLimiter::hit($throttleKey, 60);
        return back()->withErrors([
            'identifier' => 'Invalid login or password',
        ])->onlyInput('identifier');
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}