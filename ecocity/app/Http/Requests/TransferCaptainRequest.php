<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Передача капитанства подтверждается текущим паролем капитана. */
class TransferCaptainRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'member' => ['required', 'integer'],
            'password' => ['required', 'current_password'],
        ];
    }

    public function attributes(): array
    {
        return ['member' => 'Новый капитан', 'password' => 'Текущий пароль'];
    }
}
