<?php

namespace App\Http\Requests\Organization;

use App\Models\OrganizationApplication;
use Illuminate\Foundation\Http\FormRequest;

class StoreOrganizationApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', OrganizationApplication::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:FORMAL,COMMUNITY'],
            'description' => ['required', 'string', 'max:10000'],
            'category' => ['required', 'string', 'max:120'],
            'representative_name' => ['required', 'string', 'max:255'],
            'representative_position' => ['required', 'string', 'max:255'],
            'representative_email' => ['nullable', 'required_without:representative_phone', 'email', 'max:255'],
            'representative_phone' => ['nullable', 'required_without:representative_email', 'string', 'max:50'],
            'institution' => ['required_if:type,FORMAL', 'nullable', 'string', 'max:255'],
            'social_link' => ['nullable', 'url', 'max:2048'],
        ];
    }
}
