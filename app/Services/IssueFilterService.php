<?php

namespace App\Services;

use App\Models\Issue;
use Illuminate\Database\Eloquent\Builder;

class IssueFilterService
{
    public function filter(array $filters): Builder
    {
        $query = Issue::query()
            ->with(['category', 'user', 'department'])
            ->withCount(['votes', 'comments']);

        if (isset($filters['status'])) {
            $query->whereIn('status', (array) $filters['status']);
        }

        if (isset($filters['category_id'])) {
            $query->whereIn('category_id', (array) $filters['category_id']);
        }

        if (isset($filters['department_id'])) {
            $query->whereIn('department_id', (array) $filters['department_id']);
        }

        if (isset($filters['priority'])) {
            $query->whereIn('priority', (array) $filters['priority']);
        }

        if (isset($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }

        if (isset($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        if (isset($filters['has_location']) && $filters['has_location']) {
            $query->whereNotNull('latitude')
                  ->whereNotNull('longitude');
        }

        return $query;
    }
}
