<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Department extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'email',
        'phone',
        'color',
        'icon',
        'is_active'
    ];

    protected $casts = [
        'is_active' => 'boolean'
    ];

    /**
     * Get issues assigned to this department
     */
    public function issues()
    {
        return $this->hasMany(Issue::class);
    }

    /**
     * Get department users/managers
     */
    public function users()
    {
        return $this->belongsToMany(User::class, 'department_user')
            ->withPivot('role')
            ->withTimestamps();
    }

    /**
     * Scope active departments
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Get statistics for this department
     */
    public function getStatistics()
    {
        return [
            'total' => $this->issues()->count(),
            'pending' => $this->issues()->where('status', 'pending')->count(),
            'in_progress' => $this->issues()->where('status', 'in_progress')->count(),
            'resolved' => $this->issues()->where('status', 'resolved')->count(),
            'avg_resolution_time' => $this->getAverageResolutionTime(),
        ];
    }

    /**
     * Get average resolution time in days
     */
    protected function getAverageResolutionTime()
    {
        return $this->issues()
            ->where('status', 'resolved')
            ->whereNotNull('resolved_at')
            ->selectRaw('AVG(TIMESTAMPDIFF(DAY, created_at, resolved_at)) as avg_days')
            ->value('avg_days') ?? 0;
    }
}
