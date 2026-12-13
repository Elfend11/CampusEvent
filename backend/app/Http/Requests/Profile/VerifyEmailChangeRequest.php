<?php

namespace App\Http\Requests\Profile;

use Illuminate\Foundation\Http\FormRequest;

class VerifyEmailChangeRequest extends FormRequest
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
        $length = max(4, (int) config('email_verification.code_length', 6));

        return [
            'code' => ['required', 'string', "size:{$length}", 'regex:/\A[0-9]+\z/'],
        ];
    }
}
