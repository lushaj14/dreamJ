<?php

namespace App\Http\Requests\Api\V1\Dreams;

use Illuminate\Foundation\Http\FormRequest;

class SearchDreamsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'query' => ['required', 'string', 'min:2', 'max:255'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['string', 'max:50'],
            'mood_before' => ['nullable', 'string', 'in:happy,sad,anxious,calm,excited,angry,neutral,confused'],
            'is_lucid' => ['nullable', 'boolean'],
            'is_nightmare' => ['nullable', 'boolean'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ];
    }

    public function messages(): array
    {
        return [
            'query.required' => 'Search query is required.',
            'query.min' => 'Search query must be at least 2 characters long.',
            'query.max' => 'Search query cannot exceed 255 characters.',
            'date_to.after_or_equal' => 'End date must be after or equal to start date.',
        ];
    }

    public function getFilters(): array
    {
        return array_filter([
            'tags' => $this->tags,
            'mood_before' => $this->mood_before,
            'is_lucid' => $this->boolean('is_lucid'),
            'is_nightmare' => $this->boolean('is_nightmare'),
            'date_from' => $this->date_from,
            'date_to' => $this->date_to,
        ]);
    }
}