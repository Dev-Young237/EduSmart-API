<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PastPaper extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'subject_id', 'uploaded_by', 'title', 'exam_system', 'year',
        'paper_number', 'language', 'description',
        'file_path', 'file_original_name', 'file_size_bytes',
        'file_mime_type', 'file_disk',
        'is_published', 'published_at', 'download_count', 'view_count',
    ];

    protected $casts = [
        'is_published' => 'boolean',
        'published_at' => 'datetime',
        // Never expose file_path in API responses directly
    ];

    protected $hidden = ['file_path', 'file_disk'];

    public function subject(): BelongsTo  { return $this->belongsTo(Subject::class); }
    public function uploader(): BelongsTo { return $this->belongsTo(User::class, 'uploaded_by'); }
}
