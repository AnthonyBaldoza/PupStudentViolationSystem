<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use App\Models\ViolationCategory;
use Illuminate\Validation\Rule;

class StoreViolationReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', \App\Models\ViolationReport::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // One report is created for each selected student (up to 20 per incident).
            'student_ids' => ['required', 'array', 'min:1', 'max:20'],
            'student_ids.*' => ['integer', 'distinct', 'exists:students,id'],

            // Only active categories can be chosen.
            'violation_category_id' => [
                'required',
                'integer',
                Rule::exists('violation_categories', 'id')->where('is_active', true),
            ],

            'incident_at' => ['required', 'date', 'before_or_equal:now'],
            'location' => ['required', 'string', 'max:255'],

            // Only required when the chosen category is "Others".
            'other_details' => [
                Rule::requiredIf(fn () => $this->categoryIsOther()),
                'nullable',
                'string',
                'max:150',
            ],
            'description' => ['required', 'string', 'min:10', 'max:5000'],

            // Up to five supporting files, 5 MB each.
            'evidence' => ['nullable', 'array', 'max:5'],
            'evidence.*' => ['file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'other_details.required' => 'Please write what the violation was.',
            'student_ids.required' => 'Please search for and select at least one student.',
            'student_ids.min' => 'Please search for and select at least one student.',
            'student_ids.max' => 'You can report up to 20 students at once.',
            'student_ids.*.exists' => 'One of the selected students could not be found.',
            'violation_category_id.required' => 'Please select a violation category.',
            'violation_category_id.exists' => 'The selected violation category is not available.',
            'incident_at.before_or_equal' => 'The incident date and time cannot be in the future.',
            'description.min' => 'Please describe the incident in at least 10 characters.',
            'evidence.max' => 'You may attach up to 5 evidence files.',
            'evidence.*.uploaded' => 'An evidence file failed to upload. It may be larger than the server allows.',
            'evidence.*.max' => 'Each evidence file must not be larger than 5 MB.',
            'evidence.*.mimes' => 'Evidence must be JPG, PNG or PDF files.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'student_ids' => 'students',
            'incident_at' => 'incident date and time',
            'violation_category_id' => 'violation category',
        ];
    }

    private function categoryIsOther(): bool
    {
        return ViolationCategory::query()
            ->whereKey($this->input('violation_category_id'))
            ->where('is_other', true)
            ->exists();
    }
}