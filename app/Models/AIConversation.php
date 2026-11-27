<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AIConversation extends Model
{
    protected $table = 'ai_conversations';
    protected $fillable = ['user_id', 'subject_id', 'title', 'total_tokens', 'ai_model'];

    public function user(): BelongsTo     { return $this->belongsTo(User::class); }
    public function subject(): BelongsTo  { return $this->belongsTo(Subject::class); }
    public function messages(): HasMany   { return $this->hasMany(AIMessage::class, 'ai_conversation_id')->orderBy('created_at'); }
}

class AIMessage extends Model
{
    protected $table = 'ai_messages';
    protected $fillable = ['ai_conversation_id', 'role', 'content', 'tokens'];

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(AIConversation::class, 'ai_conversation_id');
    }
}
