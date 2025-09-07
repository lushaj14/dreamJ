<?php

namespace App\Http\Requests\Api\V1\Dreams;

use Illuminate\Foundation\Http\FormRequest;

class UpdateDreamRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'content' => ['nullable', 'string', 'min:10', 'max:10000'],
            'mood_before' => ['nullable', 'string', 'in:happy,sad,anxious,calm,excited,angry,neutral,confused'],
            'mood_after' => ['nullable', 'string', 'in:happy,sad,anxious,calm,excited,angry,neutral,confused'],
            'sleep_quality' => ['nullable', 'integer', 'min:1', 'max:10'],
            'tags' => ['nullable', 'array', 'max:10'],
            'tags.*' => ['string', 'max:50'],
            'is_lucid' => ['nullable', 'boolean'],
            'is_nightmare' => ['nullable', 'boolean'],
            'is_recurring' => ['nullable', 'boolean'],
            'dream_date' => ['nullable', 'date', 'before_or_equal:today'],
            'privacy_level' => ['nullable', 'string', 'in:private,shared,public'],
        ];
    }

    public function messages(): array
    {
        return [
            'content.min' => 'Dream content must be at least 10 characters long.',
            'content.max' => 'Dream content cannot exceed 10,000 characters.',
            'mood_before.in' => 'Mood before must be one of: happy, sad, anxious, calm, excited, angry, neutral, confused.',
            'mood_after.in' => 'Mood after must be one of: happy, sad, anxious, calm, excited, angry, neutral, confused.',
            'sleep_quality.between' => 'Sleep quality must be between 1 and 10.',
            'tags.max' => 'You can add maximum 10 tags.',
            'tags.*.max' => 'Each tag cannot exceed 50 characters.',
            'dream_date.before_or_equal' => 'Dream date cannot be in the future.',
            'privacy_level.in' => 'Privacy level must be private, shared, or public.',
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('is_lucid')) {
            $this->merge(['is_lucid' => $this->boolean('is_lucid')]);
        }
        if ($this->has('is_nightmare')) {
            $this->merge(['is_nightmare' => $this->boolean('is_nightmare')]);
        }
        if ($this->has('is_recurring')) {
            $this->merge(['is_recurring' => $this->boolean('is_recurring')]);
        }
    }
}