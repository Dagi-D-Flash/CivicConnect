<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Issue;
use Illuminate\Http\Request;

class DepartmentController extends Controller
{
    /**
     * Get all active departments
     */
    public function index()
    {
        $departments = Department::active()
            ->withCount(['issues'])
            ->get();

        return response()->json($departments);
    }

    /**
     * Get department details
     */
    public function show(Department $department)
    {
        $department->load(['issues' => function($query) {
            $query->latest()->limit(10);
        }]);

        return response()->json([
            'department' => $department,
            'statistics' => $department->getStatistics()
        ]);
    }

    /**
     * Get department dashboard (authenticated)
     */
    public function dashboard(Request $request, Department $department)
    {
        // Check if user belongs to this department
        if (!$request->user()->departments()->where('departments.id', $department->id)->exists()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $issues = $department->issues()
            ->with(['category', 'user', 'photos'])
            ->latest()
            ->paginate(20);

        return response()->json([
            'department' => $department,
            'issues' => $issues,
            'statistics' => $department->getStatistics()
        ]);
    }

    /**
     * Assign issue to department
     */
    public function assignIssue(Request $request, Department $department, Issue $issue)
    {
        // Check authorization
        if (!$request->user()->isAdmin() && !$request->user()->departments()->where('departments.id', $department->id)->exists()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $issue->update([
            'department_id' => $department->id,
            'assigned_at' => now()
        ]);

        // Notify department users
        foreach ($department->users as $user) {
            $user->notify(new \App\Notifications\IssueAssigned($issue, $department));
        }

        return response()->json([
            'message' => 'Issue assigned successfully',
            'issue' => $issue->load('department')
        ]);
    }

    /**
     * Update issue status (department portal)
     */
    public function updateIssueStatus(Request $request, Department $department, Issue $issue)
    {
        // Check authorization
        if (!$request->user()->departments()->where('departments.id', $department->id)->exists()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'status' => 'required|in:pending,in_progress,resolved,rejected',
            'notes' => 'nullable|string'
        ]);

        $oldStatus = $issue->status;
        
        $issue->update([
            'status' => $validated['status'],
            'resolved_at' => $validated['status'] === 'resolved' ? now() : null
        ]);

        // Add note if provided
        if (!empty($validated['notes'])) {
            $issue->comments()->create([
                'user_id' => $request->user()->id,
                'content' => $validated['notes'],
                'is_internal' => true
            ]);
        }

        // Notify issue owner
        $issue->user->notify(new \App\Notifications\IssueStatusChanged($issue, $oldStatus, $validated['status']));

        return response()->json([
            'message' => 'Status updated successfully',
            'issue' => $issue
        ]);
    }
}
