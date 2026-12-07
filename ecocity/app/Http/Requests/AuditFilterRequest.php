<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AuditFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    public function rules(): array
    {
        return [
            'user' => ['nullable', 'string', 'max:100'],
            'object_type' => ['nullable', 'string', 'max:64'],
            'action' => ['nullable', 'string', 'max:64'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ];
    }

    public function attributes(): array
    {
        return ['user' => 'Пользователь', 'object_type' => 'Тип объекта', 'action' => 'Действие', 'from' => 'Период «с»', 'to' => 'Период «по»'];
    }
}
