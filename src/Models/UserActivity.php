<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserActivity extends Model
{
    use HasFactory;

    /**
     * Create a new factory instance for the model.
     */
    protected static function newFactory(): \VmEngine\SynAuth\Database\Factories\UserActivityFactory
    {
        return \VmEngine\SynAuth\Database\Factories\UserActivityFactory::new();
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'action',
        'module',
        'feature',
        'description',
        'metadata',
        'ip_address',
        'user_agent',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'metadata' => 'array',
        ];
    }

    /**
     * Get the user for this activity.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope query to specific user.
     */
    #[Scope]
    public function forUser($query, int $userId)
    {
        $query->where('user_id', $userId);
    }

    /**
     * Scope query to specific module.
     */
    #[Scope]
    public function forModule($query, string $module)
    {
        $query->where('module', $module);
    }

    /**
     * Scope query to specific feature.
     */
    #[Scope]
    public function forFeature($query, string $feature)
    {
        $query->where('feature', $feature);
    }

    /**
     * Scope query to specific action.
     */
    #[Scope]
    public function forAction($query, string $action)
    {
        $query->where('action', $action);
    }

    /**
     * Scope query to recent activities.
     */
    #[Scope]
    public function recent($query, int $limit = 10)
    {
        $query->latest()->limit($limit);
    }
}
