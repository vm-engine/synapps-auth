<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use VmEngine\SynAuth\Database\Factories\LoginAttemptFactory;

class LoginAttempt extends Model
{
    use HasFactory;

    /**
     * Create a new factory instance for the model.
     */
    protected static function newFactory(): LoginAttemptFactory
    {
        return LoginAttemptFactory::new();
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'email',
        'user_id',
        'ip_address',
        'user_agent',
        'successful',
        'failure_reason',
        'attempted_at',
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
            'successful' => 'boolean',
            'attempted_at' => 'datetime',
        ];
    }

    /**
     * Get the user for this login attempt.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope query to specific email.
     */
    #[Scope]
    public function forEmail($query, string $email)
    {
        $query->where('email', $email);
    }

    /**
     * Scope query to failed attempts.
     */
    #[Scope]
    public function failed($query)
    {
        $query->where('successful', false);
    }

    /**
     * Scope query to successful attempts.
     */
    #[Scope]
    public function successful($query)
    {
        $query->where('successful', true);
    }

    /**
     * Scope query to recent attempts within specified minutes.
     */
    #[Scope]
    public function recent($query, int $minutes = 30)
    {
        $query->where('attempted_at', '>=', now()->subMinutes($minutes));
    }

    /**
     * Scope query to specific IP address.
     */
    #[Scope]
    public function fromIp($query, string $ipAddress)
    {
        $query->where('ip_address', $ipAddress);
    }
}
