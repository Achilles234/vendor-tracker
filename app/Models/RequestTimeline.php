<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RequestTimeline extends Model
{
    protected $fillable = [
        'vendor_request_id',
        'actor',
        'status_from',
        'status_to',
        'note',
        'attachment',
    ];

    public function vendorRequest(): BelongsTo
    {
        return $this->belongsTo(VendorRequest::class);
    }

    public function getActorLabelAttribute(): string
    {
        return match ($this->actor) {
            'vendor' => 'Vendor',
            'atasan' => 'Atasan / Manajemen',
            default => 'Internal IT',
        };
    }
}