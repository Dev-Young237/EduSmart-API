<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Topic extends Model
{
    protected $fillable = [
        'chapter_id', 'name_en', 'name_fr', 'slug',
        'description_en', 'description_fr', 'sort_order', 'is_active',
    ];

    protected $casts = ['is_active' => 'boolean'];

    public function chapter(): BelongsTo  { return $this->belongsTo(Chapter::class); }
    public function subject(): BelongsTo  { return $this->through('chapter')->has('subject'); }
}
