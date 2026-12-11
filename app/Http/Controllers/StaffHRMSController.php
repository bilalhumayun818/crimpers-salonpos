<?php

namespace App\Http\Controllers;

use App\Models\Staff;
use App\Models\StaffAttendance;
use App\Models\StaffLocationLog;
use App\Models\StaffShift;
use App\Models\Branch;
use Illuminate\Http\Request;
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
