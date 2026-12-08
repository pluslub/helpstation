<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MemoUpdateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $minDate = config('helpstation_setting.selectable_min_date');
        $maxDate = config('helpstation_setting.selectable_max_date');

        return [
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$minDate, 'before_or_equal:'.$maxDate ],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i',
                Rule::when(
                    fn() => $this->filled('start_time') &&  $this->filled('end_time'),
                'after:start_time')],

            'staff_ids' => ['array', 'nullable'],
            'staff_ids.*' => ['distinct',
                Rule::exists('staff', 'id')->withoutTrashed(),
            ],
            'content' => ['required', 'string']
        ];
    }

    public function messages()
    {
        return [
            'end_time.after' => '終了時刻は、開始時刻より後の時刻を指定してください。',
            'content.required' => ':attributeを入力してください。',
        ];
    }


    public function attributes()
    {
        return [
            'date' => '日付',
            'start_time' => '開始時刻',
            'end_time' => '終了時刻',
            'staff_ids.*' => '担当者',
            'content' => '内容',
        ];
    }
}
