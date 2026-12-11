<?php

namespace App\Http\Controllers;

use App\Services\AttendanceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class LoginController extends Controller
{
    public function showLoginForm(Request $request)
    {
        $type = $request->get('type', 'staff'); // 'staff' or 'admin'
        return view('auth.login', compact('type'));
    }

    public function login(Request $request, AttendanceService $attendanceService)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
            'attendance_latitude' => 'nullable|numeric|between:-90,90',
            'attendance_longitude' => 'nullable|numeric|between:-180,180',
            'attendance_location_address' => 'nullable|string|max:500',
            'attendance_location_missing' => 'nullable|boolean',
            'attendance_location_status' => 'nullable|string|max:50',
            'attendance_captured_at' => 'nullable|date',
            'attendance_offline_records' => 'nullable|string',
        ]);

        $credentials = $request->only('email', 'password');

        if (Auth::attempt($credentials, true)) {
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
            } elseif ($user->hasPermission('sales', 'view')) {
                return redirect()->route('invoices.index')->with('success', 'Logged in successfully.');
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
            }

            // Absolute fallback gracefully logs them out if they have zero business settings permissions.
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect('login')->withErrors(['email' => 'Your account has not been assigned any modules yet. Please contact the administrator.']);
        }

        return back()->withErrors([
            'email' => 'The provided credentials do not match our records.',
        ])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}