<?php

namespace App\Http\Requests;

use App\Enums\ParticipationFormat;
use App\Http\Requests\Concerns\RegistrationRules;
use App\Models\User;
use App\Models\VolunteerApplication;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class VolunteerApplicationRequest extends FormRequest
{
    use RegistrationRules;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeContacts();
        $this->merge(['name' => trim(preg_replace('/\s+/u', ' ', (string) $this->input('name')))]);

        if ($this->input('format') !== ParticipationFormat::Team->value) {
            $this->merge(['team_name' => null]); // при индивидуальном формате значение игнорируется
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:100', 'regex:/^\p{L}+(?:[ \-]\p{L}+)*$/u', 'regex:/^\S+(?: \S+)+$/u'],
            'email' => $this->emailFormatRules(),
            'phone' => $this->phoneFormatRules(),
            'format' => ['required', Rule::enum(ParticipationFormat::class)],
            'team_name' => ['nullable', 'required_if:format,team', 'string', 'min:3', 'max:50'],
            'direction_id' => ['required', 'integer', 'exists:directions,id'],
            'time_slots' => ['required', 'array', 'min:1'],
            'time_slots.*' => ['string', Rule::in(array_keys(VolunteerApplication::TIME_SLOTS))],
            'comment' => ['nullable', 'string', 'max:1000'],
            'consent' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.regex' => 'Укажите имя и фамилию: только буквы, пробел и дефис, минимум два слова.',
            'time_slots.required' => 'Выберите хотя бы один вариант удобного времени.',
            'time_slots.min' => 'Выберите хотя бы один вариант удобного времени.',
            'consent.accepted' => 'Необходимо согласие на обработку персональных данных.',
            'format.required' => 'Выберите формат участия.',
            'team_name.required_if' => 'Укажите название команды.',
        ];
    }

    public function attributes(): array
    {
        return [
            'format' => 'Формат участия', 'team_name' => 'Название команды',
            'direction_id' => 'Предпочтительное направление', 'time_slots' => 'Удобное время',
            'comment' => 'Комментарий', 'consent' => 'Согласие',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            if ($v->errors()->has('email')) {
                return;
            }
            $email = $this->input('email');

            if (User::where('email', $email)->exists()) {
                $v->errors()->add('email', trans('ecocity.email_taken'));
                session()->flash('email_exists', true);
            } elseif (VolunteerApplication::where('email', $email)->where('status', 'pending')->exists()) {
                $v->errors()->add('email', 'Заявка с этим адресом электронной почты уже находится на рассмотрении.');
            }
        });
    }
}
