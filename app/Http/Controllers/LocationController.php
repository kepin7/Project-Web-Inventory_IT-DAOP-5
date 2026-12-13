<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Location;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class LocationController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $locations = Location::withCount('spareParts')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $placements = Location::whereNotNull('placement')
            ->where('placement', '!=', '')
            ->distinct()
            ->orderBy('placement')
            ->pluck('placement');

        return Inertia::render('Management/Locations/Index', [
            'locations' => $locations,
            'placements' => $placements,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:locations,name',
            'placement' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'status' => 'required|in:aktif,non-aktif',
            'capacity' => 'nullable|integer|min:0',
        ]);

        $validated['placement'] = isset($validated['placement']) && trim($validated['placement']) !== ''
            ? trim($validated['placement'])
            : null;

        $maxOrder = Location::where('placement', $validated['placement'])->max('sort_order') ?? 0;
        $validated['sort_order'] = $maxOrder + 1;

        Location::create($validated);

        Activity::create([
            'user_name' => auth()->user()->name ?? 'Sistem',
            'action' => 'created',
            'description' => "Menambahkan lokasi {$validated['name']}" . ($validated['placement'] ? " di {$validated['placement']}" : ''),
            'item_name' => $validated['name'],
        ]);

        Notification::create([
            'title' => 'Lokasi Ditambahkan',
            'message' => "Lokasi {$validated['name']} berhasil dibuat.",
            'type' => 'system',
            'link' => '/management/locations',
        ]);

        return redirect()->back()->with('success', 'Lokasi berhasil ditambahkan.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Location $location)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Location $location)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Location $location)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:locations,name,' . $location->id,
            'placement' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'status' => 'required|in:aktif,non-aktif',
            'capacity' => 'nullable|integer|min:0',
        ]);

        $validated['placement'] = isset($validated['placement']) && trim($validated['placement']) !== ''
            ? trim($validated['placement'])
            : null;

        $location->update($validated);

        Activity::create([
            'user_name' => auth()->user()->name ?? 'Sistem',
            'action' => 'updated',
            'description' => "Memperbarui lokasi {$validated['name']}",
            'item_name' => $validated['name'],
        ]);

        Notification::create([
            'title' => 'Lokasi Diperbarui',
            'message' => "Lokasi {$validated['name']} berhasil diperbarui.",
            'type' => 'system',
            'link' => '/management/locations',
        ]);

        return redirect()->back()->with('success', 'Lokasi berhasil diperbarui.');
    }

    /**
     * Reorder locations and move between placement zones via drag-and-drop.
     */
    public function reorder(Request $request)
    {
        $validated = $request->validate([
            'moved_id' => 'nullable|integer|exists:locations,id',
            'groups' => 'required|array',
            'groups.*.placement' => 'nullable|string|max:255',
            'groups.*.location_ids' => 'present|array',
            'groups.*.location_ids.*' => 'integer|exists:locations,id',
        ]);

        $movedLocation = null;
        $oldPlacement = null;
        $newPlacement = null;

        if (!empty($validated['moved_id'])) {
            $movedLocation = Location::find($validated['moved_id']);
            $oldPlacement = $movedLocation?->placement;
        }

        DB::transaction(function () use ($validated, $movedLocation, &$newPlacement) {
            foreach ($validated['groups'] as $group) {
                $placement = isset($group['placement']) && trim((string) $group['placement']) !== ''
                    ? trim((string) $group['placement'])
                    : null;

                foreach ($group['location_ids'] as $index => $locationId) {
                    Location::where('id', $locationId)->update([
                        'placement' => $placement,
                        'sort_order' => $index + 1,
                    ]);

                    if ($movedLocation && (int) $locationId === (int) $movedLocation->id) {
                        $newPlacement = $placement;
                    }
                }
            }
        });

        if ($movedLocation && $oldPlacement !== $newPlacement) {
            $targetLabel = $newPlacement ?: 'Belum Ditempatkan';
            Activity::create([
                'user_name' => auth()->user()->name ?? 'Sistem',
                'action' => 'updated',
                'description' => "Memindahkan lokasi {$movedLocation->name} ke penempatan {$targetLabel}",
                'item_name' => $movedLocation->name,
            ]);
        }

        return redirect()->back()->with('success', 'Penempatan dan urutan lokasi berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Location $location)
    {
        if ($location->spareParts()->count() > 0) {
            return redirect()->back()->with('error', 'Lokasi tidak dapat dihapus karena masih memiliki barang terdaftar.');
        }

        $locationName = $location->name;
        $location->delete();

        Activity::create([
            'user_name' => auth()->user()->name ?? 'Sistem',
            'action' => 'deleted',
            'description' => "Menghapus lokasi {$locationName}",
            'item_name' => $locationName,
        ]);

        Notification::create([
            'title' => 'Lokasi Dihapus',
            'message' => "Lokasi {$locationName} berhasil dihapus.",
            'type' => 'system',
            'link' => '/management/locations',
        ]);

        return redirect()->back()->with('success', 'Lokasi berhasil dihapus.');
    }
}