<?php

namespace App\Http\Requests\Concerns;

use App\Support\Phone;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Правила, общие для /register, /profile и /volunteer. */
trait RegistrationRules
{
    protected function emailFormatRules(): array
    {
        return ['required', 'string', 'email:rfc', 'max:255'];
    }

    protected function emailRules(?int $ignoreId = null): array
    {
        return array_merge($this->emailFormatRules(), [Rule::unique('users', 'email')->ignore($ignoreId)]);
    }

    protected function phoneFormatRules(): array
    {
        return ['required', 'regex:/^\+7\d{10}$/'];
    }

    protected function phoneRules(?int $ignoreId = null): array
    {
        return array_merge($this->phoneFormatRules(), [Rule::unique('users', 'phone')->ignore($ignoreId)]);
    }

    protected function passwordRules(): array
    {
        return ['required', 'string', 'confirmed', Password::min(8)->letters()->numbers()];
    }

    /** Приводит email к нижнему регистру, телефон — к виду +77011234567. */
    protected function normalizeContacts(): void
    {
        if ($this->has('email')) {
            $this->merge(['email' => mb_strtolower(trim((string) $this->input('email')))]);
        }
        if ($this->has('phone')) {
            $this->merge(['phone' => Phone::normalize($this->input('phone')) ?? trim((string) $this->input('phone'))]);
        }
    }
}
