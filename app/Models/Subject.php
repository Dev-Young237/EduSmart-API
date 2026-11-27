<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subject extends Model
{
    protected $fillable = [
        'name_en', 'name_fr', 'slug', 'education_system',
        'applicable_levels', 'color', 'icon', 'is_active', 'sort_order',
    ];

    protected $casts = [
        'applicable_levels' => 'array',
        'is_active'         => 'boolean',
    ];

    public function chapters(): HasMany
    {
        return $this->hasMany(Chapter::class)->orderBy('sort_order');
    }

    public function pastPapers(): HasMany
    {
        return $this->hasMany(PastPaper::class);
    }

    public function aiConversations(): HasMany
    {
        return $this->hasMany(AIConversation::class);
    }
}
