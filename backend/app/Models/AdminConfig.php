<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;

class AdminConfig extends Model
{
    use HasFactory;

    protected $fillable = [
        'key',
        'value',
        'type',
        'group',
        'description',
        'validation_rules',
        'is_public',
        'is_encrypted',
        'updated_by',
    ];

    protected $casts = [
        'value' => 'array',
        'validation_rules' => 'array',
        'is_public' => 'boolean',
        'is_encrypted' => 'boolean',
    ];

    // Configuration types
    public const TYPE_STRING = 'string';
    public const TYPE_INTEGER = 'integer';
    public const TYPE_BOOLEAN = 'boolean';
    public const TYPE_ARRAY = 'array';
    public const TYPE_JSON = 'json';

    // Configuration groups
    public const GROUP_ADS = 'ads';
    public const GROUP_GROWTH = 'growth';
    public const GROUP_FEATURES = 'features';
    public const GROUP_MODERATION = 'moderation';
    public const GROUP_ANALYTICS = 'analytics';
    public const GROUP_SECURITY = 'security';
    public const GROUP_COMPLIANCE = 'compliance';

    /**
     * Get the user who last updated this config
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Get config value with type casting
     */
    public function getCastedValue()
    {
        if ($this->is_encrypted && $this->value) {
            $decrypted = decrypt($this->value);
            return $this->castValue($decrypted);
        }

        return $this->castValue($this->value);
    }

    /**
     * Cast value to appropriate type
     */
    private function castValue($value)
    {
        return match ($this->type) {
            self::TYPE_BOOLEAN => (bool) $value,
            self::TYPE_INTEGER => (int) $value,
            self::TYPE_STRING => (string) $value,
            self::TYPE_ARRAY, self::TYPE_JSON => is_array($value) ? $value : json_decode($value, true),
            default => $value,
        };
    }

    /**
     * Set config value with optional encryption
     */
    public function setValue($value): void
    {
        if ($this->is_encrypted) {
            $this->value = encrypt($value);
        } else {
            $this->value = $value;
        }

        // Clear cache
        Cache::forget("admin_config_{$this->key}");
    }

    /**
     * Get configuration value by key with caching
     */
    public static function get(string $key, $default = null)
    {
        return Cache::remember("admin_config_{$key}", 3600, function () use ($key, $default) {
            $config = self::where('key', $key)->first();
            return $config ? $config->getCastedValue() : $default;
        });
    }

    /**
     * Set configuration value by key
     */
    public static function set(string $key, $value, ?string $type = null, ?string $group = null): self
    {
        $config = self::firstOrNew(['key' => $key]);
        
        if (!$config->exists) {
            $config->type = $type ?? self::TYPE_STRING;
            $config->group = $group ?? self::GROUP_FEATURES;
        }

        $config->setValue($value);
        $config->updated_by = auth()->id();
        $config->save();

        // Log the change
        AuditLog::logAction(
            $config->wasRecentlyCreated ? AuditLog::ACTION_CREATED : AuditLog::ACTION_UPDATED,
            $config,
            ['key' => $key, 'new_value' => $value],
            AuditLog::SEVERITY_MEDIUM,
            ['config', $group]
        );

        return $config;
    }

    /**
     * Get all configs for a group
     */
    public static function getGroup(string $group): array
    {
        return self::where('group', $group)
                   ->get()
                   ->mapWithKeys(function ($config) {
                       return [$config->key => $config->getCastedValue()];
                   })
                   ->toArray();
    }

    /**
     * Get public configs (for API endpoints)
     */
    public static function getPublicConfigs(): array
    {
        return self::where('is_public', true)
                   ->get()
                   ->mapWithKeys(function ($config) {
                       return [$config->key => $config->getCastedValue()];
                   })
                   ->toArray();
    }

    /**
     * Seed default admin configurations
     */
    public static function seedDefaults(): void
    {
        $defaults = [
            // Ads Configuration
            'ads.banner_journal_enabled' => [
                'value' => true,
                'type' => self::TYPE_BOOLEAN,
                'group' => self::GROUP_ADS,
                'description' => 'Enable banner ads on journal list',
                'is_public' => true,
            ],
            'ads.banner_community_enabled' => [
                'value' => true,
                'type' => self::TYPE_BOOLEAN,
                'group' => self::GROUP_ADS,
                'description' => 'Enable banner ads on community feed',
                'is_public' => true,
            ],
            'ads.native_community_frequency' => [
                'value' => 8,
                'type' => self::TYPE_INTEGER,
                'group' => self::GROUP_ADS,
                'description' => 'Show native ad every N posts in community feed',
                'is_public' => true,
            ],
            'ads.interstitial_daily_cap' => [
                'value' => 2,
                'type' => self::TYPE_INTEGER,
                'group' => self::GROUP_ADS,
                'description' => 'Maximum interstitial ads per user per day',
                'is_public' => true,
            ],
            'ads.rewarded_daily_cap' => [
                'value' => 3,
                'type' => self::TYPE_INTEGER,
                'group' => self::GROUP_ADS,
                'description' => 'Maximum rewarded ads per user per day',
                'is_public' => true,
            ],

            // Growth Configuration
            'growth.referral_reward_days' => [
                'value' => 7,
                'type' => self::TYPE_INTEGER,
                'group' => self::GROUP_GROWTH,
                'description' => 'Days of premium access for successful referrals',
                'is_public' => false,
            ],
            'growth.streak_threshold_weekly' => [
                'value' => 7,
                'type' => self::TYPE_INTEGER,
                'group' => self::GROUP_GROWTH,
                'description' => 'Days required for weekly streak badge',
                'is_public' => false,
            ],
            'growth.streak_threshold_monthly' => [
                'value' => 30,
                'type' => self::TYPE_INTEGER,
                'group' => self::GROUP_GROWTH,
                'description' => 'Days required for monthly streak badge',
                'is_public' => false,
            ],

            // Feature Flags
            'features.community_enabled' => [
                'value' => true,
                'type' => self::TYPE_BOOLEAN,
                'group' => self::GROUP_FEATURES,
                'description' => 'Enable community features',
                'is_public' => true,
            ],
            'features.ai_analysis_enabled' => [
                'value' => true,
                'type' => self::TYPE_BOOLEAN,
                'group' => self::GROUP_FEATURES,
                'description' => 'Enable AI dream analysis',
                'is_public' => true,
            ],
            'features.premium_features_enabled' => [
                'value' => true,
                'type' => self::TYPE_BOOLEAN,
                'group' => self::GROUP_FEATURES,
                'description' => 'Enable premium subscription features',
                'is_public' => true,
            ],

            // Moderation Settings
            'moderation.auto_flag_threshold' => [
                'value' => 3,
                'type' => self::TYPE_INTEGER,
                'group' => self::GROUP_MODERATION,
                'description' => 'Number of reports needed to auto-flag content',
                'is_public' => false,
            ],
            'moderation.toxicity_threshold' => [
                'value' => 0.8,
                'type' => self::TYPE_STRING,
                'group' => self::GROUP_MODERATION,
                'description' => 'AI toxicity detection threshold (0-1)',
                'is_public' => false,
            ],
        ];

        foreach ($defaults as $key => $config) {
            if (!self::where('key', $key)->exists()) {
                self::create([
                    'key' => $key,
                    'value' => $config['value'],
                    'type' => $config['type'],
                    'group' => $config['group'],
                    'description' => $config['description'],
                    'is_public' => $config['is_public'] ?? false,
                    'is_encrypted' => $config['is_encrypted'] ?? false,
                ]);
            }
        }
    }

    /**
     * Clear all configuration cache
     */
    public static function clearCache(): void
    {
        $keys = self::pluck('key');
        foreach ($keys as $key) {
            Cache::forget("admin_config_{$key}");
        }
    }

    /**
     * Scope query to specific group
     */
    public function scopeGroup($query, string $group)
    {
        return $query->where('group', $group);
    }

    /**
     * Scope query to public configs
     */
    public function scopePublic($query)
    {
        return $query->where('is_public', true);
    }
}