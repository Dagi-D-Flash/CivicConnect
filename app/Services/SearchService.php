<?php

namespace App\Services;

use App\Models\Issue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

class SearchService
{
    public function search(string $query, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $searchQuery = Issue::query()
            ->with(['category', 'user', 'department'])
            ->withCount(['votes', 'comments']);

        // Full-text search
        if (!empty($query)) {
            $searchQuery->where(function (Builder $q) use ($query) {
                $q->where('title', 'like', "%{$query}%")
                  ->orWhere('description', 'like', "%{$query}%")
                  ->orWhere('location', 'like', "%{$query}%");
            });
        }

        // Apply filters
        if (!empty($filters['status'])) {
            $searchQuery->where('status', $filters['status']);
        }

        if (!empty($filters['category_id'])) {
            $searchQuery->where('category_id', $filters['category_id']);
        }

        if (!empty($filters['department_id'])) {
            $searchQuery->where('department_id', $filters['department_id']);
        }

        if (!empty($filters['priority'])) {
            $searchQuery->where('priority', $filters['priority']);
        }

        // Date range filter
        if (!empty($filters['date_from'])) {
            $searchQuery->where('created_at', '>=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $searchQuery->where('created_at', '<=', $filters['date_to']);
        }

        // Sorting
        $sortBy = $filters['sort_by'] ?? 'created_at';
        $sortOrder = $filters['sort_order'] ?? 'desc';
        $searchQuery->orderBy($sortBy, $sortOrder);

        return $searchQuery->paginate($perPage);
    }
}
