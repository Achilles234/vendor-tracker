<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OperationalLog extends Model
{
    protected $fillable = [
        'occurred_at',
        'stage',
        'reference_code',
        'actor_name',
        'actor_role',
        'summary',
        'vendor_request_id',
    ];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'date',
        ];
    }

    public function vendorRequest(): BelongsTo
    {
        return $this->belongsTo(VendorRequest::class);
    }
}