<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Issue;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\IssuesExport;

class ExportController extends Controller
{
    /**
     * Export issues to PDF
     */
    public function pdf(Request $request)
    {
        $validated = $request->validate([
            'status' => 'nullable|string',
            'category_id' => 'nullable|exists:categories,id',
            'department_id' => 'nullable|exists:departments,id',
            'from_date' => 'nullable|date',
            'to_date' => 'nullable|date'
        ]);

        $issues = $this->getFilteredIssues($validated);

        $pdf = Pdf::loadView('exports.issues-pdf', [
            'issues' => $issues,
            'filters' => $validated,
            'generatedAt' => now()
        ]);

        return $pdf->download('issues-' . now()->format('Y-m-d') . '.pdf');
    }

    /**
     * Export issues to Excel
     */
    public function excel(Request $request)
    {
        $validated = $request->validate([
            'status' => 'nullable|string',
            'category_id' => 'nullable|exists:categories,id',
            'department_id' => 'nullable|exists:departments,id',
            'from_date' => 'nullable|date',
            'to_date' => 'nullable|date'
        ]);

        return Excel::download(
            new IssuesExport($validated),
            'issues-' . now()->format('Y-m-d') . '.xlsx'
        );
    }

    /**
     * Export issues to CSV
     */
    public function csv(Request $request)
    {
        $validated = $request->validate([
            'status' => 'nullable|string',
            'category_id' => 'nullable|exists:categories,id',
            'department_id' => 'nullable|exists:departments,id',
            'from_date' => 'nullable|date',
            'to_date' => 'nullable|date'
        ]);

        return Excel::download(
            new IssuesExport($validated),
            'issues-' . now()->format('Y-m-d') . '.csv',
            \Maatwebsite\Excel\Excel::CSV
        );
    }

    /**
     * Get filtered issues
     */
    protected function getFilteredIssues(array $filters)
    {
        $query = Issue::with(['category', 'user', 'department']);

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        if (!empty($filters['department_id'])) {
            $query->where('department_id', $filters['department_id']);
        }

        if (!empty($filters['from_date'])) {
            $query->whereDate('created_at', '>=', $filters['from_date']);
        }

        if (!empty($filters['to_date'])) {
            $query->whereDate('created_at', '<=', $filters['to_date']);
        }

        return $query->latest()->get();
    }
}
