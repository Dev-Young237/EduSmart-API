<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamSession extends Model
{
    protected $table = 'exam_sessions';

    protected $fillable = [
        'user_id',
        'subject_id',
        'exam_system',
        'status',
        'total_questions',
        'answered',
        'correct',
        'score_percent',
        'time_taken_seconds',
        'time_limit_seconds',
        'started_at',
        'completed_at',
    ];

    protected $casts = [
        'total_questions'    => 'integer',
        'answered'           => 'integer',
        'correct'            => 'integer',
        'score_percent'      => 'float',
        'time_taken_seconds' => 'integer',
        'time_limit_seconds' => 'integer',
        'started_at'         => 'datetime',
        'completed_at'       => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }
}
