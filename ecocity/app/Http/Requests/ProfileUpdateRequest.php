<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\RegistrationRules;
use Illuminate\Foundation\Http\FormRequest;

class ProfileUpdateRequest extends FormRequest
{
    use RegistrationRules;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeContacts();
    }

    public function rules(): array
    {
        $id = $this->user()->id;

        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'phone' => $this->phoneRules($id),
            'email' => $this->emailRules($id),
        ];
    }
}
