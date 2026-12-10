<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ProductVersion extends Model
{
    protected $fillable = [
        'product_id',
        'version_no',
        'status',
        'created_by',
        'submitted_at',
    ];

    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function marketAnalyses(): HasMany
    {
        return $this->hasMany(MarketAnalysis::class, 'version_id');
    }

    public function design(): HasOne
    {
        return $this->hasOne(ProductDesign::class, 'version_id');
    }

    public function packages(): HasMany
    {
        return $this->hasMany(Package::class, 'version_id');
    }

    public function benchmarks(): HasMany
    {
        return $this->hasMany(Benchmark::class, 'version_id');
    }

    public function improvementActions(): HasMany
    {
        return $this->hasMany(ImprovementAction::class, 'version_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class, 'version_id')->orderByDesc('reviewed_at');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'version_id')->orderByDesc('created_at');
    }

    public function isLocked(): bool
    {
        return in_array($this->status, ['pilot_submitted', 'final_submitted', 'approved'], true);
    }

    public function isEditableDraft(): bool
    {
        return in_array($this->status, ['draft', 'pilot_rejected', 'revision_required', 'pilot_approved'], true);
    }

    public function canEditFacts(): bool
    {
        return in_array($this->status, ['draft', 'pilot_rejected', 'revision_required', 'pilot_approved'], true);
    }

    public function statusMeta(): array
    {
        return match ($this->status) {
            'draft' => ['label' => 'Draft', 'class' => 'bg-secondary-subtle text-secondary-emphasis border'],
            'pilot_submitted' => ['label' => 'Pilot Review Pending', 'class' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle'],
            'pilot_approved' => ['label' => 'Pilot Approved', 'class' => 'bg-info-subtle text-info-emphasis border border-info-subtle'],
            'pilot_rejected' => ['label' => 'Pilot Revision Needed', 'class' => 'bg-danger-subtle text-danger-emphasis border border-danger-subtle'],
            'final_submitted' => ['label' => 'Final Review Pending', 'class' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle'],
            'approved' => ['label' => 'Approved for Launch', 'class' => 'bg-success-subtle text-success-emphasis border border-success-subtle'],
            'revision_required' => ['label' => 'Revision Required', 'class' => 'bg-danger-subtle text-danger-emphasis border border-danger-subtle'],
            default => ['label' => ucfirst($this->status), 'class' => 'bg-light text-dark border'],
        };
    }
}
