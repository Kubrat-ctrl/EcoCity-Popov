<?php

namespace App\Http\Requests;

use App\Models\Event;
use App\Support\Tz;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/** Создание и редактирование мероприятия (раздел 7.1). Права проверяются в контроллере (Policy). */
class EventRequest extends FormRequest
{
    /** 403 раньше валидации: не-администратор не должен получать ошибки формы. */
    public function authorize(): bool
    {
        $event = $this->route('event');

        return (bool) $this->user()?->can($event ? 'update' : 'create', $event ?? Event::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'title' => trim((string) preg_replace('/\s+/u', ' ', (string) $this->input('title'))),
            'address' => trim((string) preg_replace('/\s+/u', ' ', (string) $this->input('address'))),
            'description' => trim(str_replace(["\r\n", "\r"], "\n", (string) $this->input('description'))),
            'remove_image' => $this->boolean('remove_image'),
        ]);
    }

    public function rules(): array
    {
        $dt = ['required', 'date_format:Y-m-d\TH:i'];

        return [
            'title' => ['required', 'string', 'min:5', 'max:150'],
            'direction_id' => ['required', 'integer', 'exists:directions,id'],
            'description' => ['required', 'string', 'min:50', 'max:10000'],
            'starts_at' => $dt,
            'ends_at' => $dt,
            'address' => ['required', 'string', 'max:255'],
            'capacity' => ['required', 'integer', 'min:'.(int) config('ecocity.min_team_size'), 'max:1000'],
            'reg_starts_at' => $dt,
            'reg_ends_at' => $dt,
            'image' => ['nullable', 'file', 'mimetypes:image/jpeg,image/png,image/webp', 'max:2048',
                'dimensions:min_width=800,min_height=450,max_width=8000,max_height=8000'],
            'remove_image' => ['boolean'],
            'version' => [$this->isMethod('PUT') ? 'required' : 'nullable', 'integer', 'min:1'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            if ($v->errors()->hasAny(['starts_at', 'ends_at', 'reg_starts_at', 'reg_ends_at'])) {
                return;
            }
            [$s, $e, $rs, $re] = array_map(fn ($k) => Tz::fromInput($this->input($k)), ['starts_at', 'ends_at', 'reg_starts_at', 'reg_ends_at']);
            if ($e <= $s) {
                $v->errors()->add('ends_at', trans('events.ends_before_start'));
            } elseif ($s->diffInMinutes($e) > 720) {
                $v->errors()->add('ends_at', trans('events.too_long'));
            }
            if ($re < $rs) {
                $v->errors()->add('reg_ends_at', trans('events.reg_order'));
            } elseif ($re > $s) {
                $v->errors()->add('reg_ends_at', trans('events.reg_after_start'));
            }
        });
    }

    public function attributes(): array
    {
        return [
            'title' => 'Название', 'direction_id' => 'Направление деятельности', 'description' => 'Описание',
            'starts_at' => 'Начало мероприятия', 'ends_at' => 'Окончание мероприятия', 'address' => 'Адрес места проведения',
            'capacity' => 'Максимальное количество участников', 'reg_starts_at' => 'Начало регистрации',
            'reg_ends_at' => 'Окончание регистрации', 'image' => 'Изображение', 'version' => 'Версия записи',
        ];
    }

    public function messages(): array
    {
        return [
            'date_format' => 'Поле «:attribute» должно быть датой и временем.',
            'image.mimetypes' => 'Допустимые форматы изображения: JPEG, PNG или WebP.',
            'image.max' => 'Размер изображения не должен превышать 2 МБ.',
            'image.dimensions' => 'Размер изображения — не менее 800×450 пикселей (и не более 8000×8000).',
            'image.uploaded' => 'Не удалось загрузить изображение: проверьте, что его размер не превышает 2 МБ.',
        ];
    }
}
