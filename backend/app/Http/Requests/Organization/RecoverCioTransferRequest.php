<?php

namespace App\Http\Requests\Organization;

use Illuminate\Foundation\Http\FormRequest;

class RecoverCioTransferRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'candidate_email' => ['required', 'email', 'max:255'],
            'recovery_reason' => ['required', 'string', 'min:20', 'max:2000'],
            'verification_notes' => ['required', 'string', 'min:20', 'max:4000'],
        ];
    }
}
