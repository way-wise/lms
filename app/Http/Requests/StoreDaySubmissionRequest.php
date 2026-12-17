<?php

namespace App\Http\Requests;

use App\Models\CourseDay;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDaySubmissionRequest extends FormRequest
{
    public const MIN_ANSWER_LENGTH = 10;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var CourseDay $day */
        $day = $this->route('day');

        return [
            'answer' => [
                Rule::requiredIf($day->hasQuestion()),
                'nullable',
                'string',
                'min:'.self::MIN_ANSWER_LENGTH,
                'max:10000',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'answer.required' => 'Please answer the question to unlock the next day.',
            'answer.min' => 'Your answer is a bit short — please write at least :min characters.',
        ];
    }
}
