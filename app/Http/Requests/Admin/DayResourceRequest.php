<?php

namespace App\Http\Requests\Admin;

use App\Models\DayResource;
use App\ResourceType;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DayResourceRequest extends FormRequest
{
    public const MAX_PDF_KILOBYTES = 20480;

    /**
     * Keep resource errors apart from the day form on the same page.
     *
     * @var string
     */
    protected $errorBag = 'resource';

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
        /** @var DayResource|null $existing */
        $existing = $this->route('dayResource');
        $hasStoredPdf = $existing?->type === ResourceType::Pdf && filled($existing->file_path);

        return [
            'type' => ['required', Rule::enum(ResourceType::class)],
            'title' => ['required', 'string', 'max:255'],
            'body' => ['nullable', 'string', 'max:200000', Rule::requiredIf($this->isType(ResourceType::RichText))],
            'url' => [
                'nullable',
                'url:http,https',
                'max:2048',
                Rule::requiredIf($this->isType(ResourceType::Youtube) || $this->isType(ResourceType::Link)),
                function (string $attribute, mixed $value, Closure $fail): void {
                    if ($this->isType(ResourceType::Youtube) && DayResource::youtubeIdFrom($value) === null) {
                        $fail('Please enter a valid YouTube video link.');
                    }
                },
            ],
            'file' => [
                'nullable',
                'file',
                'mimes:pdf',
                'max:'.self::MAX_PDF_KILOBYTES,
                Rule::requiredIf($this->isType(ResourceType::Pdf) && ! $hasStoredPdf),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'body.required' => 'Please write some content for this rich text resource.',
            'url.required' => 'Please enter a link.',
            'file.required' => 'Please choose a PDF to upload.',
        ];
    }

    public function resourceType(): ResourceType
    {
        return ResourceType::from($this->string('type')->toString());
    }

    private function isType(ResourceType $type): bool
    {
        return $this->input('type') === $type->value;
    }
}
