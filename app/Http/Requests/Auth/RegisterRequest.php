<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'name'             => 'required|string|max:255',
            'email'            => 'required|email|unique:users,email|max:255',
            'password'         => 'required|string|min:8|confirmed',
            'education_system' => 'required|in:Anglophone,Francophone',
            'level'            => [
                'required',
                'in:GCE O Level,GCE A Level,BEPC,Probatoire,Baccalauréat',
                function ($attr, $value, $fail) {
                    $system = $this->input('education_system');
                    $anglophone = ['GCE O Level', 'GCE A Level'];
                    $francophone = ['BEPC', 'Probatoire', 'Baccalauréat'];
                    if ($system === 'Anglophone' && !in_array($value, $anglophone)) {
                        $fail('The selected level is not valid for the Anglophone system.');
                    }
                    if ($system === 'Francophone' && !in_array($value, $francophone)) {
                        $fail('The selected level is not valid for the Francophone system.');
                    }
                },
            ],
            'school'        => 'nullable|string|max:255',
            'city'          => 'nullable|string|max:255',
            'preferred_lang'=> 'nullable|in:en,fr',
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique'    => 'This email address is already registered.',
            'password.min'    => 'Password must be at least 8 characters.',
            'password.confirmed' => 'Passwords do not match.',
        ];
    }
}
