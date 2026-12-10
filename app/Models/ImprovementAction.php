<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImprovementAction extends Model
{
    protected $fillable = [
        'version_id',
        'assigned_to',
        'source_type',
        'source_ref',
        'action',
        'priority',
        'due_date',
        'status',
        'evidence_ref',
        'evidence_file',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
        ];
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(ProductVersion::class, 'version_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }
}
