<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RejectJoinRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['comment' => ['nullable', 'string', 'max:500']];
    }

    public function attributes(): array
    {
        return ['comment' => 'Комментарий'];
    }
}
