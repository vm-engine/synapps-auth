<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Laravel\Sanctum\PersonalAccessToken;
use VmEngine\SynAuth\Database\Factories\ApiTokenFactory;

class ApiToken extends PersonalAccessToken
{
    use HasFactory;

    /**
     * Token type constants.
     */
    public const TYPE_ACCESS = 'access';

    public const TYPE_REFRESH = 'refresh';

    public const TYPE_TEMPORARY = 'temporary';

    public const TYPE_PERMANENT = 'permanent';

    /**
     * The table associated with the model.
     */
    protected $table = 'api_tokens';

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'tokenable_type',
        'tokenable_id',
        'name',
        'token',
        'type',
        'abilities',
        'device_id',
        'last_used_at',
        'expires_at',
    ];

    /**
     * The attributes that should be cast.
     */
    protected function casts(): array
    {
        return [
            'abilities' => 'json',
            'last_used_at' => 'datetime',
            'expires_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Get the device associated with this token.
     */
    public function device(): BelongsTo
    {
        return $this->belongsTo(ApiDevice::class, 'device_id', 'device_id');
    }

    /**
     * Check if the token has expired.
     */
    public function isExpired(): bool
    {
        if ($this->expires_at === null) {
            return false;
        }

        return $this->expires_at->isPast();
    }

    /**
     * Check if the token is valid (not expired and user is active).
     */
    public function isValid(): bool
    {
        if ($this->isExpired()) {
            return false;
        }

        // Check if tokenable (user) is still active
        if ($this->tokenable && method_exists($this->tokenable, 'isActive')) {
            return $this->tokenable->isActive();
        }

        return true;
    }

    /**
     * Scope a query to only include tokens of a specific type.
     */
    public function scopeOfType($query, string $type)
    {
        return $query->where('type', $type);
    }

    /**
     * Scope a query to only include valid (non-expired) tokens.
     */
    public function scopeValid($query)
    {
        return $query->where(function ($q) {
            $q->whereNull('expires_at')
                ->orWhere('expires_at', '>', now());
        });
    }

    /**
     * Scope a query to only include expired tokens.
     */
    public function scopeExpired($query)
    {
        return $query->where('expires_at', '<=', now());
    }

    /**
     * Scope a query to only include access tokens.
     */
    public function scopeAccess($query)
    {
        return $query->where('type', self::TYPE_ACCESS);
    }

    /**
     * Scope a query to only include refresh tokens.
     */
    public function scopeRefreshTokens($query)
    {
        return $query->where('type', self::TYPE_REFRESH);
    }

    /**
     * Scope a query to only include temporary tokens.
     */
    public function scopeTemporary($query)
    {
        return $query->where('type', self::TYPE_TEMPORARY);
    }

    /**
     * Scope a query to only include permanent tokens.
     */
    public function scopePermanent($query)
    {
        return $query->where('type', self::TYPE_PERMANENT);
    }

    /**
     * Update the last used timestamp.
     */
    public function touchLastUsed(): void
    {
        $this->forceFill(['last_used_at' => now()])->save();
    }

    /**
     * Create a new factory instance for the model.
     */
    protected static function newFactory()
    {
        return ApiTokenFactory::new();
    }
}
