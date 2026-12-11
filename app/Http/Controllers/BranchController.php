<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Branch;
use App\Models\Staff;
use Illuminate\Support\Facades\DB;

class BranchController extends Controller
{
    public function switch(Request $request)
    {
        $branchId = $request->input('branch_id');
        
        if (Branch::where('id', $branchId)->exists()) {
            session(['current_branch_id' => $branchId]);
            session(['skip_pearl_city_404_once' => true]);
        }

        return back()->with('success', 'Branch switched successfully!');
    }

    public function updateHours(Request $request, Branch $branch)
    {
        $validated = $request->validate([
            'opening_time' => 'required|date_format:H:i',
            'closing_time' => 'required|date_format:H:i|after:opening_time',
            'latitude' => 'nullable|numeric|between:-90,90|required_with:longitude',
            'longitude' => 'nullable|numeric|between:-180,180|required_with:latitude',
            'allowed_radius_m' => 'required|integer|min:1|max:50000',
        ]);

        DB::transaction(function () use ($branch, $validated) {
            $branch->update([
                'opening_time' => $validated['opening_time'],
                'closing_time' => $validated['closing_time'],
                'latitude' => $validated['latitude'] ?? null,
                'longitude' => $validated['longitude'] ?? null,
                'allowed_radius_m' => $validated['allowed_radius_m'],
            ]);

            Staff::withoutGlobalScopes()
                ->where('branch_id', $branch->id)
                ->update([
                    'shift_start' => $validated['opening_time'],
                    'shift_end' => $validated['closing_time'],
                ]);
        });

        return back()->with('success', "Branch hours, location and attendance radius updated for {$branch->name}");
    }
}
