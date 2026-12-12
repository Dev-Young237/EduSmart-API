<?php

namespace App\Http\Requests\AI;

use Illuminate\Foundation\Http\FormRequest;

class ChatRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'message'         => 'required|string|min:2|max:4000',
            'conversation_id' => 'nullable|integer|exists:ai_conversations,id',
            'subject'         => 'nullable|string|max:100',
            'topic'           => 'nullable|string|max:100',
            'language'        => 'nullable|in:en,fr',
            'mode'            => 'nullable|in:auto,step_by_step,guided',
            'weak_topics'     => 'nullable|array|max:10',
            'weak_topics.*'   => 'string|max:120',
        ];
    }

    public function messages(): array
    {
        return [
            'message.required' => 'Please enter your question.',
            'message.max'      => 'Message is too long (max 4000 characters).',
        ];
    }
}
