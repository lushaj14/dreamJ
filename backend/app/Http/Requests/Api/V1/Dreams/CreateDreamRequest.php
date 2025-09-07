<?php

namespace App\Http\Requests\Api\V1\Dreams;

use Illuminate\Foundation\Http\FormRequest;

class CreateDreamRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'content' => ['required', 'string', 'min:10', 'max:10000'],
            'mood_before' => ['nullable', 'string', 'in:happy,sad,anxious,calm,excited,angry,neutral,confused'],
            'mood_after' => ['nullable', 'string', 'in:happy,sad,anxious,calm,excited,angry,neutral,confused'],
            'sleep_quality' => ['nullable', 'integer', 'min:1', 'max:10'],
            'tags' => ['nullable', 'array', 'max:10'],
            'tags.*' => ['string', 'max:50'],
            'is_lucid' => ['boolean'],
            'is_nightmare' => ['boolean'],
            'is_recurring' => ['boolean'],
            'dream_date' => ['nullable', 'date', 'before_or_equal:today'],
            'recorded_at' => ['nullable', 'date', 'before_or_equal:now'],
            'privacy_level' => ['nullable', 'string', 'in:private,shared,public'],
            'request_analysis' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'content.required' => 'Dream content is required.',
            'content.min' => 'Dream content must be at least 10 characters long.',
            'content.max' => 'Dream content cannot exceed 10,000 characters.',
            'mood_before.in' => 'Mood before must be one of: happy, sad, anxious, calm, excited, angry, neutral, confused.',
            'mood_after.in' => 'Mood after must be one of: happy, sad, anxious, calm, excited, angry, neutral, confused.',
            'sleep_quality.between' => 'Sleep quality must be between 1 and 10.',
            'tags.max' => 'You can add maximum 10 tags.',
            'tags.*.max' => 'Each tag cannot exceed 50 characters.',
            'dream_date.before_or_equal' => 'Dream date cannot be in the future.',
            'recorded_at.before_or_equal' => 'Recording time cannot be in the future.',
            'privacy_level.in' => 'Privacy level must be private, shared, or public.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_lucid' => $this->boolean('is_lucid'),
            'is_nightmare' => $this->boolean('is_nightmare'),
            'is_recurring' => $this->boolean('is_recurring'),
            'request_analysis' => $this->boolean('request_analysis'),
        ]);
    }
}