<?php

namespace App\Http\Controllers;

use App\Models\Staff;
use App\Models\StaffAttendance;
use App\Models\StaffLocationLog;
use App\Models\StaffShift;
use App\Models\Branch;
use App\Services\AttendanceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class StaffHRMSController extends Controller
{
    public function index(Request $request)
    {
        StaffAttendance::autoCheckout();

        $isAdmin = auth()->user()->isAdmin();
        $selectedBranchId = $isAdmin ? $request->input('branch_id') : null;

        $staffQuery = $isAdmin ? Staff::withoutGlobalScopes() : Staff::query();
        if ($selectedBranchId) {
            $staffQuery->where('branch_id', $selectedBranchId);
        }
        $staff = $staffQuery->with('branch')->get();

        $today = Carbon::today()->toDateString();
        $attendanceQuery = $isAdmin
            ? StaffAttendance::withoutGlobalScopes()
            : StaffAttendance::query();
        if ($selectedBranchId) {
            $attendanceQuery->where('branch_id', $selectedBranchId);
        }
        $attendances = $attendanceQuery
            ->with('branch')
            ->whereDate('attendance_date', $today)
            ->get()
            ->keyBy('staff_id');

        $branches = $isAdmin ? Branch::where('is_active', true)->get() : collect();
        $todayLocationLogs = StaffLocationLog::whereIn('staff_id', $staff->pluck('id'))
            ->whereDate('logged_at', $today)
            ->orderByDesc('logged_at')
            ->get()
            ->groupBy('staff_id');

        return view('staff.hrms', compact('staff', 'attendances', 'branches', 'isAdmin', 'selectedBranchId', 'todayLocationLogs'));
    }

    public function resolveLocationAddress(Request $request, AttendanceService $attendanceService)
    {
        $validated = $request->validate([
            'staff_id' => 'required|integer',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
        ]);

        $latitude = (float) $validated['latitude'];
        $longitude = (float) $validated['longitude'];
        $latitudeRange = [$latitude - 0.000001, $latitude + 0.000001];
        $longitudeRange = [$longitude - 0.000001, $longitude + 0.000001];
        $staffQuery = auth()->user()->isAdmin() ? Staff::withoutGlobalScopes() : Staff::query();
        $staff = $staffQuery->findOrFail($validated['staff_id']);
        $locationLog = $staff->locationLogs()
            ->whereBetween('latitude', $latitudeRange)
            ->whereBetween('longitude', $longitudeRange)
            ->latest('logged_at')
            ->first();
        $isCurrentLocation = $staff->current_latitude !== null
            && $staff->current_longitude !== null
            && abs($staff->current_latitude - $latitude) <= 0.000001
            && abs($staff->current_longitude - $longitude) <= 0.000001;

        if (!$locationLog && !$isCurrentLocation) {
            abort(404);
        }

        $address = $locationLog?->location_address
            ?: $attendanceService->resolveStoredLocationAddress($latitude, $longitude);
        if (!$address) {
            return response()->json([
                'message' => 'No place name was returned. Please retry later; the coordinates are still saved.',
            ], 422);
        }

        DB::transaction(function () use ($staff, $latitudeRange, $longitudeRange, $address, $isCurrentLocation) {
            StaffLocationLog::where('staff_id', $staff->id)
                ->whereBetween('latitude', $latitudeRange)
                ->whereBetween('longitude', $longitudeRange)
                ->where(function ($query) {
                    $query->whereNull('location_address')->orWhere('location_address', '');
                })
                ->update(['location_address' => $address]);

            StaffAttendance::withoutGlobalScopes()
                ->where('staff_id', $staff->id)
                ->whereBetween('latitude', $latitudeRange)
                ->whereBetween('longitude', $longitudeRange)
                ->where(function ($query) {
                    $query->whereNull('location_address')->orWhere('location_address', '');
                })
                ->update(['location_address' => $address]);

            if ($isCurrentLocation) {
                $staff->forceFill(['current_location_address' => $address])->save();
            }
        });

        return response()->json(['address' => $address]);
    }

    public function markAttendance(Request $request)
    {
        $staff = Staff::findOrFail($request->staff_id);
        $today = Carbon::today()->toDateString();
        
        $attendance = StaffAttendance::updateOrCreate(
            ['staff_id' => $staff->id, 'attendance_date' => $today],
            [
                'status' => $request->status,
                'check_in_time' => $request->status === 'present' ? now() : null,
                'check_out_time' => $request->status === 'absent' ? null : null,
            ]
        );

        return response()->json(['success' => true, 'attendance' => $attendance]);
    }

    public function assignShift(Request $request)
    {
        $staff = Staff::findOrFail($request->staff_id);
        $staff->update([
            'shift_start' => $request->shift_start,
            'shift_end' => $request->shift_end,
        ]);
        
        return response()->json(['success' => true]);
    }

    public function updateSalary(Request $request)
    {
        $staff = Staff::findOrFail($request->staff_id);
        $salaryVal = $request->base_salary ?? $request->salary;
        $staff->update([
            'salary'                  => $salaryVal,
            'base_salary'             => $salaryVal,
            'commission_per_customer' => $request->commission_per_customer,
            'commission_per_service'  => $request->commission_per_service,
            'shift_start'             => $request->shift_start,
            'shift_end'               => $request->shift_end,
        ]);

        return response()->json(['success' => true]);
    }
}
