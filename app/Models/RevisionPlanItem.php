<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RevisionPlanItem extends Model
{
    protected $table = 'revision_plan_items';

    protected $fillable = [
        'user_id',
        'subject_id',
        'topic_id',
        'title',
        'notes',
        'scheduled_date',
        'scheduled_time',
        'duration_minutes',
        'is_completed',
        'completed_at',
    ];

    protected $casts = [
        'scheduled_date'   => 'date',
        'duration_minutes' => 'integer',
        'is_completed'     => 'boolean',
        'completed_at'     => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function topic(): BelongsTo
    {
        return $this->belongsTo(Topic::class);
    }
}
