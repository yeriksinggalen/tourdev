<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeedbackAnswer extends Model
{
    protected $fillable = [
        'response_id',
        'attribute_key',
        'importance',
        'performance',
        'answer_text',
    ];

    public function response(): BelongsTo
    {
        return $this->belongsTo(FeedbackResponse::class, 'response_id');
    }
}
