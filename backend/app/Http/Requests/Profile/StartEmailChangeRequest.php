<?php

namespace App\Http\Requests\Profile;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StartEmailChangeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'new_email' => [
                'required',
                'string',
                'email:filter',
                'max:255',
                Rule::unique('users', 'email')
                    ->ignore($this->user()->getAuthIdentifier()),
            ],
            'current_password' => ['required', 'string', 'current_password:web'],
        ];
    }
}
