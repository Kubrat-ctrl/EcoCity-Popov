<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('markAttendance', $this->route('event'));
    }

    public function rules(): array
    {
        return ['attended' => ['nullable', 'array'], 'attended.*' => ['integer']];
    }
}
