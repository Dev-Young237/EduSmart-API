<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'name'          => 'sometimes|string|max:255',
            'school'        => 'nullable|string|max:255',
            'city'          => 'nullable|string|max:255',
            'preferred_lang'=> 'sometimes|in:en,fr',
            'level'         => 'sometimes|in:GCE O Level,GCE A Level,BEPC,Probatoire,Baccalauréat',
        ];
    }
}
