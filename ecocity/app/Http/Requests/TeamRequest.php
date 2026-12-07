<?php

namespace App\Http\Requests;

use App\Models\Team;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

/** Создание и редактирование команды. Права проверяются в контроллере (Policy). */
class TeamRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Повторяющиеся пробелы схлопываются до проверки длины и уникальности. */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) preg_replace('/\s+/u', ' ', (string) $this->input('name'))),
            'description' => trim((string) $this->input('description')),
        ]);
    }

    public function rules(): array
    {
        $ignore = $this->route('team')?->id;

        return [
            'name' => [
                'required', 'string', 'min:3', 'max:50',
                function (string $attribute, mixed $value, Closure $fail) use ($ignore) {
                    $exists = Team::active()->where('name_key', Team::makeKey($value))
                        ->when($ignore, fn ($q) => $q->where('id', '!=', $ignore))->exists();
                    if ($exists) {
                        $fail(trans('teams.name_taken'));
                    }
                },
            ],
            'description' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'Название', 'description' => 'Описание'];
    }
}
