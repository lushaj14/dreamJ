<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AdEventRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true; // Auth handled by middleware
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'events' => 'required|array|min:1|max:100',
            'events.*.type' => 'required|string|in:impression,click,close,reward,error,load_start,load_success,load_fail',
            'events.*.adType' => 'required|string|in:banner,native,interstitial,rewarded,house',
            'events.*.placement' => 'required|string|max:100',
            'events.*.provider' => 'nullable|string|max:50',
            'events.*.timestamp' => 'required|integer|min:0',
            'events.*.sessionId' => 'required|string|max:100',
            'events.*.userId' => 'nullable|string|max:100',
            
            // Metadata validation
            'events.*.metadata' => 'nullable|array',
            'events.*.metadata.loadLatency' => 'nullable|numeric|min:0',
            'events.*.metadata.errorCode' => 'nullable|string|max:50',
            'events.*.metadata.errorMessage' => 'nullable|string|max:500',
            'events.*.metadata.revenue' => 'nullable|numeric|min:0',
            'events.*.metadata.ecpm' => 'nullable|numeric|min:0',
            'events.*.metadata.networkName' => 'nullable|string|max:100',
            'events.*.metadata.adSize' => 'nullable|string|max:50',
            'events.*.metadata.creativeId' => 'nullable|string|max:100',
            'events.*.metadata.position' => 'nullable|integer|min:0',
            'events.*.metadata.campaignId' => 'nullable|string|max:100',
            'events.*.metadata.campaignType' => 'nullable|string|max:50',
            'events.*.metadata.rewardType' => 'nullable|string|max:50',
            'events.*.metadata.rewardValue' => 'nullable|numeric|min:0',
            'events.*.metadata.rewardDuration' => 'nullable|integer|min:0',
        ];
    }

    /**
     * Get custom error messages for validation rules.
     */
    public function messages(): array
    {
        return [
            'events.required' => 'At least one ad event is required.',
            'events.max' => 'Maximum 100 events can be processed at once.',
            'events.*.type.in' => 'Invalid ad event type.',
            'events.*.adType.in' => 'Invalid ad type.',
            'events.*.timestamp.required' => 'Event timestamp is required.',
            'events.*.timestamp.integer' => 'Event timestamp must be a valid unix timestamp.',
            'events.*.sessionId.required' => 'Session ID is required for all events.',
            'events.*.placement.required' => 'Ad placement identifier is required.',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     */
    public function attributes(): array
    {
        return [
            'events.*.type' => 'event type',
            'events.*.adType' => 'ad type',
            'events.*.placement' => 'ad placement',
            'events.*.timestamp' => 'timestamp',
            'events.*.sessionId' => 'session ID',
        ];
    }

    /**
     * Configure the validator instance.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            // Custom validation logic
            $events = $this->input('events', []);
            
            foreach ($events as $index => $event) {
                // Validate timestamp is not too far in the future or past
                $timestamp = $event['timestamp'] ?? 0;
                $now = time();
                $oneHourAgo = $now - 3600;
                $fiveMinutesFromNow = $now + 300;
                
                if ($timestamp < $oneHourAgo || $timestamp > $fiveMinutesFromNow) {
                    $validator->errors()->add(
                        "events.{$index}.timestamp",
                        'Event timestamp must be within the last hour and not more than 5 minutes in the future.'
                    );
                }

                // Validate required metadata for specific event types
                $eventType = $event['type'] ?? '';
                $metadata = $event['metadata'] ?? [];

                if ($eventType === 'error' && empty($metadata['errorMessage'])) {
                    $validator->errors()->add(
                        "events.{$index}.metadata.errorMessage",
                        'Error message is required for error events.'
                    );
                }

                if ($eventType === 'reward' && empty($metadata['rewardType'])) {
                    $validator->errors()->add(
                        "events.{$index}.metadata.rewardType",
                        'Reward type is required for reward events.'
                    );
                }

                // Validate placement format
                $placement = $event['placement'] ?? '';
                $validPlacements = [
                    'banner_journal_list',
                    'banner_community_feed',
                    'banner_insights_list',
                    'native_journal_feed',
                    'native_community_feed',
                    'interstitial_analysis_exit',
                    'interstitial_share_complete',
                    'rewarded_premium_preview',
                    'rewarded_watermark_removal',
                    'house_ad_premium_upsell',
                ];

                if (!in_array($placement, $validPlacements)) {
                    $validator->errors()->add(
                        "events.{$index}.placement",
                        "Invalid placement identifier: {$placement}"
                    );
                }
            }
        });
    }
}