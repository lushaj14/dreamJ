<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class ProcessAdEventsBatch implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 300; // 5 minutes
    public $tries = 3;
    public $maxExceptions = 5;

    /**
     * Create a new job instance.
     */
    public function __construct(
        private array $events
    ) {
        $this->onQueue('ads');
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            // Validate events before processing
            $validEvents = $this->validateEvents($this->events);
            
            if (empty($validEvents)) {
                Log::warning('No valid events to process in batch');
                return;
            }

            // Store events in database
            $this->storeEvents($validEvents);
            
            // Update user metrics
            $this->updateUserMetrics($validEvents);
            
            // Process revenue events
            $this->processRevenueEvents($validEvents);
            
            // Update ad frequency tracking
            $this->updateFrequencyTracking($validEvents);

            Log::info('Successfully processed ad events batch', [
                'events_count' => count($validEvents),
                'job_id' => $this->job->getJobId(),
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to process ad events batch', [
                'error' => $e->getMessage(),
                'events_count' => count($this->events),
                'job_id' => $this->job?->getJobId(),
            ]);

            // Re-throw to trigger retry mechanism
            throw $e;
        }
    }

    /**
     * Handle job failure
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('Ad events batch job failed permanently', [
            'error' => $exception->getMessage(),
            'events_count' => count($this->events),
            'job_id' => $this->job?->getJobId(),
        ]);

        // Could send alert to monitoring system here
    }

    /**
     * Validate events structure and data integrity
     */
    private function validateEvents(array $events): array
    {
        $validEvents = [];
        $now = now();
        $oneHourAgo = $now->subHour();

        foreach ($events as $event) {
            // Check required fields
            if (!isset($event['type'], $event['ad_type'], $event['placement'], $event['timestamp'])) {
                Log::warning('Invalid event structure', ['event' => $event]);
                continue;
            }

            // Check timestamp validity (not older than 1 hour, not in future)
            $eventTime = Carbon::createFromTimestamp($event['timestamp']);
            if ($eventTime->lt($oneHourAgo) || $eventTime->gt($now)) {
                Log::warning('Invalid event timestamp', ['event' => $event, 'timestamp' => $eventTime]);
                continue;
            }

            // Clean and sanitize event data
            $cleanEvent = $this->sanitizeEvent($event);
            $validEvents[] = $cleanEvent;
        }

        return $validEvents;
    }

    /**
     * Sanitize event data
     */
    private function sanitizeEvent(array $event): array
    {
        return [
            'type' => $event['type'],
            'ad_type' => $event['ad_type'],
            'placement' => $event['placement'],
            'provider' => $event['provider'] ?? null,
            'timestamp' => $event['timestamp'],
            'session_id' => $event['session_id'],
            'user_id' => $event['user_id'] ?? null,
            'user_ip' => $event['user_ip'] ?? null,
            'user_agent' => substr($event['user_agent'] ?? '', 0, 500), // Truncate user agent
            'metadata' => json_encode($event['metadata'] ?? []),
            'revenue' => isset($event['revenue']) ? (float) $event['revenue'] : null,
            'ecpm' => isset($event['ecpm']) ? (float) $event['ecpm'] : null,
            'app_version' => $event['app_version'] ?? null,
            'device_type' => $event['device_type'] ?? 'mobile',
            'created_at' => $event['created_at'] ?? now(),
            'processed_at' => now(),
        ];
    }

    /**
     * Store events in database
     */
    private function storeEvents(array $events): void
    {
        // Use chunking for large batches
        $chunks = array_chunk($events, 100);
        
        foreach ($chunks as $chunk) {
            DB::table('ad_events')->insert($chunk);
        }
    }

    /**
     * Update user-level metrics
     */
    private function updateUserMetrics(array $events): void
    {
        $userMetrics = [];

        foreach ($events as $event) {
            $userId = $event['user_id'];
            if (!$userId) continue;

            if (!isset($userMetrics[$userId])) {
                $userMetrics[$userId] = [
                    'impressions' => 0,
                    'clicks' => 0,
                    'rewards' => 0,
                    'revenue' => 0,
                ];
            }

            switch ($event['type']) {
                case 'impression':
                    $userMetrics[$userId]['impressions']++;
                    break;
                case 'click':
                    $userMetrics[$userId]['clicks']++;
                    break;
                case 'reward':
                    $userMetrics[$userId]['rewards']++;
                    break;
            }

            if ($event['revenue']) {
                $userMetrics[$userId]['revenue'] += $event['revenue'];
            }
        }

        // Update user metrics in database
        foreach ($userMetrics as $userId => $metrics) {
            DB::table('user_ad_metrics')->updateOrInsert(
                [
                    'user_id' => $userId,
                    'date' => now()->toDateString(),
                ],
                [
                    'impressions' => DB::raw('impressions + ' . $metrics['impressions']),
                    'clicks' => DB::raw('clicks + ' . $metrics['clicks']),
                    'rewards' => DB::raw('rewards + ' . $metrics['rewards']),
                    'revenue' => DB::raw('revenue + ' . $metrics['revenue']),
                    'updated_at' => now(),
                ]
            );
        }
    }

    /**
     * Process revenue events for reporting
     */
    private function processRevenueEvents(array $events): void
    {
        $revenueEvents = array_filter($events, fn($e) => $e['revenue'] > 0);
        
        if (empty($revenueEvents)) {
            return;
        }

        $dailyRevenue = [];
        $providerRevenue = [];

        foreach ($revenueEvents as $event) {
            $date = Carbon::createFromTimestamp($event['timestamp'])->toDateString();
            $provider = $event['provider'] ?? 'unknown';

            // Daily revenue aggregation
            if (!isset($dailyRevenue[$date])) {
                $dailyRevenue[$date] = 0;
            }
            $dailyRevenue[$date] += $event['revenue'];

            // Provider revenue aggregation
            if (!isset($providerRevenue[$provider][$date])) {
                $providerRevenue[$provider][$date] = 0;
            }
            $providerRevenue[$provider][$date] += $event['revenue'];
        }

        // Update daily revenue metrics
        foreach ($dailyRevenue as $date => $revenue) {
            DB::table('ad_revenue_daily')->updateOrInsert(
                ['date' => $date],
                [
                    'total_revenue' => DB::raw('total_revenue + ' . $revenue),
                    'updated_at' => now(),
                ]
            );
        }

        // Update provider revenue metrics
        foreach ($providerRevenue as $provider => $dateRevenues) {
            foreach ($dateRevenues as $date => $revenue) {
                DB::table('ad_revenue_by_provider')->updateOrInsert(
                    [
                        'provider' => $provider,
                        'date' => $date,
                    ],
                    [
                        'revenue' => DB::raw('revenue + ' . $revenue),
                        'updated_at' => now(),
                    ]
                );
            }
        }
    }

    /**
     * Update ad frequency tracking for users
     */
    private function updateFrequencyTracking(array $events): void
    {
        $userFrequency = [];

        foreach ($events as $event) {
            $userId = $event['user_id'];
            if (!$userId || $event['type'] !== 'impression') {
                continue;
            }

            $placement = $event['placement'];
            $date = Carbon::createFromTimestamp($event['timestamp'])->toDateString();

            if (!isset($userFrequency[$userId][$placement][$date])) {
                $userFrequency[$userId][$placement][$date] = 0;
            }
            $userFrequency[$userId][$placement][$date]++;
        }

        // Update frequency tracking in database
        foreach ($userFrequency as $userId => $placements) {
            foreach ($placements as $placement => $dates) {
                foreach ($dates as $date => $count) {
                    DB::table('user_ad_frequency')->updateOrInsert(
                        [
                            'user_id' => $userId,
                            'placement' => $placement,
                            'date' => $date,
                        ],
                        [
                            'impression_count' => DB::raw('impression_count + ' . $count),
                            'updated_at' => now(),
                        ]
                    );
                }
            }
        }
    }
}