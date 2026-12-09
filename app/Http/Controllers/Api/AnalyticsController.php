<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Issue;
use App\Models\Category;
use App\Models\Department;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AnalyticsController extends Controller
{
    /**
     * Get dashboard statistics
     */
    public function dashboard()
    {
        return response()->json([
            'overview' => $this->getOverview(),
            'by_status' => $this->getIssuesByStatus(),
            'by_category' => $this->getIssuesByCategory(),
            'by_department' => $this->getIssuesByDepartment(),
            'trends' => $this->getTrends(),
            'top_locations' => $this->getTopLocations()
        ]);
    }

    /**
     * Get overview statistics
     */
    protected function getOverview()
    {
        $total = Issue::count();
        $pending = Issue::where('status', 'pending')->count();
        $inProgress = Issue::where('status', 'in_progress')->count();
        $resolved = Issue::where('status', 'resolved')->count();

        return [
            'total_issues' => $total,
            'pending' => $pending,
            'in_progress' => $inProgress,
            'resolved' => $resolved,
            'resolution_rate' => $total > 0 ? round(($resolved / $total) * 100, 2) : 0,
            'total_users' => \App\Models\User::count(),
            'total_comments' => \App\Models\Comment::count(),
            'total_votes' => \App\Models\Vote::count(),
        ];
    }

    /**
     * Get issues by status
     */
    protected function getIssuesByStatus()
    {
        return Issue::select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->get()
            ->map(function($item) {
                return [
                    'status' => $item->status,
                    'count' => $item->count,
                    'label' => ucfirst($item->status)
                ];
            });
    }

    /**
     * Get issues by category
     */
    protected function getIssuesByCategory()
    {
        return Category::withCount('issues')
            ->orderByDesc('issues_count')
            ->get()
            ->map(function($category) {
                return [
                    'category' => $category->name,
                    'count' => $category->issues_count,
                    'color' => $category->color
                ];
            });
    }

    /**
     * Get issues by department
     */
    protected function getIssuesByDepartment()
    {
        return Department::withCount('issues')
            ->orderByDesc('issues_count')
            ->get()
            ->map(function($department) {
                return [
                    'department' => $department->name,
                    'count' => $department->issues_count,
                    'color' => $department->color
                ];
            });
    }

    /**
     * Get monthly trends (last 12 months)
     */
    protected function getTrends()
    {
        return Issue::select(
                DB::raw('DATE_FORMAT(created_at, "%Y-%m") as month'),
                DB::raw('count(*) as total'),
                DB::raw('sum(case when status = "resolved" then 1 else 0 end) as resolved')
            )
            ->where('created_at', '>=', now()->subMonths(12))
            ->groupBy('month')
            ->orderBy('month')
            ->get();
    }

    /**
     * Get top locations by issue count
     */
    protected function getTopLocations()
    {
        // Simplified version - group by rounded coordinates
        return Issue::select(
                DB::raw('ROUND(latitude, 2) as lat'),
                DB::raw('ROUND(longitude, 2) as lng'),
                DB::raw('count(*) as count')
            )
            ->groupBy('lat', 'lng')
            ->orderByDesc('count')
            ->limit(10)
            ->get();
    }

    /**
     * Get resolution time statistics
     */
    public function resolutionTime()
    {
        $resolved = Issue::where('status', 'resolved')
            ->whereNotNull('resolved_at')
            ->selectRaw('AVG(TIMESTAMPDIFF(DAY, created_at, resolved_at)) as avg_days')
            ->selectRaw('MIN(TIMESTAMPDIFF(DAY, created_at, resolved_at)) as min_days')
            ->selectRaw('MAX(TIMESTAMPDIFF(DAY, created_at, resolved_at)) as max_days')
            ->first();

        return response()->json([
            'average_days' => round($resolved->avg_days ?? 0, 1),
            'fastest_days' => $resolved->min_days ?? 0,
            'slowest_days' => $resolved->max_days ?? 0
        ]);
    }
}
