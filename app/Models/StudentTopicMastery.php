<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentTopicMastery extends Model
{
    protected $table = 'student_topic_mastery';

    protected $fillable = [
        'user_id',
        'topic_id',
        'mastery_score',
        'mastery_level',
        'attempts',
        'correct_answers',
        'last_studied_at',
        'mastered_at',
    ];

    protected $casts = [
        'mastery_score'   => 'integer',
        'attempts'        => 'integer',
        'correct_answers' => 'integer',
        'last_studied_at' => 'datetime',
        'mastered_at'     => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function topic(): BelongsTo
    {
        return $this->belongsTo(Topic::class);
    }

    /**
     * Derive mastery_level enum from a 0-100 score.
     */
    public static function levelFromScore(int $score, int $attempts = 1): string
    {
        if ($attempts === 0 && $score === 0) {
            return 'not_started';
        }
        if ($score >= 80) {
            return 'mastered';
        }
        if ($score >= 60) {
            return 'proficient';
        }
        if ($score >= 45) {
            return 'developing';
        }
        return 'weak';
    }
}
