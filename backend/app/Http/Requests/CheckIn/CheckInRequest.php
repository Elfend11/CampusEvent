<?php

namespace App\Http\Requests\CheckIn;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;

class CheckInRequest extends FormRequest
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
        $eventIdRules = $this->user()?->hasRole(UserRole::SUPER_ADMIN)
            ? ['sometimes']
            : ['required'];

        return [
            'token' => ['required', 'string', 'max:255'],
            'event_id' => [...$eventIdRules, 'integer', 'exists:events,id'],
        ];
    }
}
