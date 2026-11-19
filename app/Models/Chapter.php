<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Chapter extends Model
{
    protected $fillable = [
        'subject_id', 'name_en', 'name_fr', 'slug', 'applicable_levels', 'sort_order', 'is_active',
    ];

    protected $casts = [
        'applicable_levels' => 'array',
        'is_active'         => 'boolean',
    ];

    public function subject(): BelongsTo { return $this->belongsTo(Subject::class); }
    public function topics(): HasMany    { return $this->hasMany(Topic::class)->orderBy('sort_order'); }
}
