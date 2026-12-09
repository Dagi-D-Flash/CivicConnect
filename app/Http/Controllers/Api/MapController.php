<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Issue;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MapController extends Controller
{
    /**
     * Get clustered issues for map display
     */
    public function clusters(Request $request)
    {
        $validated = $request->validate([
            'zoom' => 'required|integer|min:1|max:20',
            'bounds' => 'nullable|array',
            'bounds.ne_lat' => 'required_with:bounds|numeric',
            'bounds.ne_lng' => 'required_with:bounds|numeric',
            'bounds.sw_lat' => 'required_with:bounds|numeric',
            'bounds.sw_lng' => 'required_with:bounds|numeric',
        ]);

        $zoom = $validated['zoom'];
        $precision = $this->getPrecisionForZoom($zoom);

        $query = Issue::select(
            DB::raw("ROUND(latitude, $precision) as cluster_lat"),
            DB::raw("ROUND(longitude, $precision) as cluster_lng"),
            DB::raw('COUNT(*) as count'),
            DB::raw('GROUP_CONCAT(id) as issue_ids')
        )->where('status', '!=', 'rejected');

        // Apply bounds filter if provided
        if (!empty($validated['bounds'])) {
            $query->whereBetween('latitude', [
                $validated['bounds']['sw_lat'],
                $validated['bounds']['ne_lat']
            ])->whereBetween('longitude', [
                $validated['bounds']['sw_lng'],
                $validated['bounds']['ne_lng']
            ]);
        }

        $clusters = $query->groupBy('cluster_lat', 'cluster_lng')
            ->having('count', '>', 0)
            ->get();

        return response()->json([
            'clusters' => $clusters->map(function($cluster) {
                return [
                    'lat' => (float) $cluster->cluster_lat,
                    'lng' => (float) $cluster->cluster_lng,
                    'count' => $cluster->count,
                    'issues' => $cluster->count === 1 ? 
                        Issue::find(explode(',', $cluster->issue_ids)[0]) : 
                        null
                ];
            })
        ]);
    }

    /**
     * Get nearby issues
     */
    public function nearby(Request $request)
    {
        $validated = $request->validate([
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'radius' => 'nullable|numeric|min:0.1|max:50', // km
            'limit' => 'nullable|integer|min:1|max:100'
        ]);

        $lat = $validated['latitude'];
        $lng = $validated['longitude'];
        $radius = $validated['radius'] ?? 5; // Default 5km
        $limit = $validated['limit'] ?? 20;

        // Haversine formula for distance calculation
        $issues = Issue::select('*')
            ->selectRaw(
                "(6371 * acos(cos(radians(?)) * cos(radians(latitude)) * 
                cos(radians(longitude) - radians(?)) + sin(radians(?)) * 
                sin(radians(latitude)))) AS distance",
                [$lat, $lng, $lat]
            )
            ->where('status', '!=', 'rejected')
            ->having('distance', '<', $radius)
            ->orderBy('distance')
            ->limit($limit)
            ->with(['category', 'photos'])
            ->get();

        return response()->json([
            'issues' => $issues,
            'center' => [
                'lat' => $lat,
                'lng' => $lng
            ],
            'radius' => $radius
        ]);
    }

    /**
     * Get issues within a geographic area
     */
    public function withinBounds(Request $request)
    {
        $validated = $request->validate([
            'ne_lat' => 'required|numeric',
            'ne_lng' => 'required|numeric',
            'sw_lat' => 'required|numeric',
            'sw_lng' => 'required|numeric',
            'status' => 'nullable|string',
            'category_id' => 'nullable|exists:categories,id'
        ]);

        $query = Issue::whereBetween('latitude', [
                $validated['sw_lat'],
                $validated['ne_lat']
            ])
            ->whereBetween('longitude', [
                $validated['sw_lng'],
                $validated['ne_lng']
            ]);

        if (!empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        if (!empty($validated['category_id'])) {
            $query->where('category_id', $validated['category_id']);
        }

        $issues = $query->with(['category', 'photos'])
            ->latest()
            ->limit(100)
            ->get();

        return response()->json(['issues' => $issues]);
    }

    /**
     * Get precision for zoom level
     */
    protected function getPrecisionForZoom(int $zoom): int
    {
        if ($zoom <= 5) return 0;
        if ($zoom <= 8) return 1;
        if ($zoom <= 11) return 2;
        if ($zoom <= 14) return 3;
        return 4;
    }
}
