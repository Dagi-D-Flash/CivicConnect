<?php

namespace App\Exports;

use App\Models\Issue;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

class IssuesExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize
{
    protected $filters;

    public function __construct(array $filters = [])
    {
        $this->filters = $filters;
    }

    /**
     * Get collection of issues
     */
    public function collection()
    {
        $query = Issue::with(['category', 'user', 'department']);

        if (!empty($this->filters['status'])) {
            $query->where('status', $this->filters['status']);
        }

        if (!empty($this->filters['category_id'])) {
            $query->where('category_id', $this->filters['category_id']);
        }

        if (!empty($this->filters['department_id'])) {
            $query->where('department_id', $this->filters['department_id']);
        }

        if (!empty($this->filters['from_date'])) {
            $query->whereDate('created_at', '>=', $this->filters['from_date']);
        }

        if (!empty($this->filters['to_date'])) {
            $query->whereDate('created_at', '<=', $this->filters['to_date']);
        }

        return $query->latest()->get();
    }

    /**
     * Define headings
     */
    public function headings(): array
    {
        return [
            'ID',
            'Title',
            'Description',
            'Category',
            'Status',
            'Reporter',
            'Department',
            'Votes',
            'Comments',
            'Location',
            'Created At',
            'Resolved At'
        ];
    }

    /**
     * Map data for export
     */
    public function map($issue): array
    {
        return [
            $issue->id,
            $issue->title,
            strip_tags($issue->description),
            $issue->category->name ?? 'N/A',
            ucfirst($issue->status),
            $issue->user->name ?? 'Anonymous',
            $issue->department->name ?? 'Unassigned',
            $issue->votes_count,
            $issue->comments_count,
            $issue->latitude . ', ' . $issue->longitude,
            $issue->created_at->format('Y-m-d H:i:s'),
            $issue->resolved_at ? $issue->resolved_at->format('Y-m-d H:i:s') : 'N/A'
        ];
    }
}
