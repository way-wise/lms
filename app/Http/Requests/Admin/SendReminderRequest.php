<?php

namespace App\Http\Requests\Admin;

use App\Models\Course;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SendReminderRequest extends FormRequest
{
    public const MAX_SUBJECT_LENGTH = 150;

    public const MAX_BODY_LENGTH = 5000;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'course_id' => ['required', 'integer', Rule::exists(Course::class, 'id')->where('is_published', true)],
            'subject' => ['required', 'string', 'max:'.self::MAX_SUBJECT_LENGTH],
            'body' => ['required', 'string', 'max:'.self::MAX_BODY_LENGTH],
            'learner_ids' => ['required', 'array', 'min:1'],
            'learner_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('enrollments', 'user_id')->where('course_id', (int) $this->input('course_id')),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'learner_ids.required' => 'Select at least one learner to remind.',
            'learner_ids.*.exists' => 'One of the selected learners is not enrolled in this course.',
        ];
    }
}
