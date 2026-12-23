<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class VendorRequest extends Model
{
    protected $fillable = [
        'ticket_code',
        'title',
        'type',
        'priority',
        'module',
        'field_issue',
        'expected_result',
        'status',
        'requested_at',
        'target_date',
        'completed_at',
    ];

    protected $casts = [
        'requested_at' => 'date',
        'target_date' => 'date',
        'completed_at' => 'datetime',
    ];

    public function timelines(): HasMany
    {
        return $this->hasMany(RequestTimeline::class)->latest();
    }

    public function getAgingDaysAttribute(): int
    {
        $start = $this->requested_at ? Carbon::parse($this->requested_at)->startOfDay() : $this->created_at->copy()->startOfDay();
        $end = ($this->status === 'done' && $this->completed_at)
            ? Carbon::parse($this->completed_at)->startOfDay()
            : now()->startOfDay();

        return max(0, $start->diffInDays($end));
    }

    public function getHealthStatusAttribute(): array
    {
        if ($this->status === 'done') {
            return [
                'code' => 'done',
                'label' => 'Selesai (Live)',
                'color' => 'emerald',
            ];
        }

        if ($this->target_date && now()->startOfDay()->gt(Carbon::parse($this->target_date)->startOfDay())) {
            return [
                'code' => 'delayed',
                'label' => 'Lewat Target',
                'color' => 'rose',
            ];
        }

        if ($this->target_date && now()->startOfDay()->diffInDays(Carbon::parse($this->target_date)->startOfDay(), false) <= 2) {
            return [
                'code' => 'at_risk',
                'label' => 'Mendekati Deadline',
                'color' => 'amber',
            ];
        }

        return [
            'code' => 'on_track',
            'label' => 'On Track',
            'color' => 'sky',
        ];
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'draft' => 'Draft / Diajukan',
            'waiting_vendor' => 'Menunggu Respon Vendor',
            'in_progress' => 'Dikerjakan Vendor',
            'uat_testing' => 'UAT / Testing Lapangan',
            'revision_needed' => 'Perlu Revisi',
            'done' => 'Selesai / Live',
            default => ucfirst($this->status),
        };
    }

    public function getPriorityLabelAttribute(): string
    {
        return match ($this->priority) {
            'critical' => 'Critical',
            'high' => 'High',
            'medium' => 'Medium',
            'low' => 'Low',
            default => ucfirst($this->priority),
        };
    }
}