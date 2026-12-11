<?php

namespace App\Http\Controllers;

use App\Models\Place;
use Illuminate\Http\Request;

class PlaceController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:120',
        ]);

        $maxOrder = (int) Place::max('sort_order');

        Place::create([
            'name' => trim($validated['name']),
            'is_active' => true,
            'sort_order' => $maxOrder + 1,
        ]);

        return redirect()->back()->with('success', 'Place added successfully.');
    }

    public function update(Request $request, Place $place)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:120',
        ]);

        $place->update([
            'name' => trim($validated['name']),
        ]);

        return redirect()->back()->with('success', 'Place updated successfully.');
    }

    public function toggle(Place $place)
    {
        $place->update([
            'is_active' => !$place->is_active,
        ]);

        return redirect()->back()->with('success', $place->is_active ? 'Place enabled.' : 'Place disabled.');
    }
}

