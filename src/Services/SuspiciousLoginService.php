<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;
use Throwable;
use VmEngine\SynAuth\Enums\LoginFailureReason;
use VmEngine\SynAuth\Models\BlockedIp;
use VmEngine\SynAuth\Models\LoginAttempt;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Notifications\SuspiciousLogin;

/**
 * Judges a web sign-in against the user's earlier ones: a new browser gets an email notice; a new
 * browser from a new place, or travel faster than possible, also gets an emailed code.
 *
 * A browser is recognised by a long-lived cookie whose hash is stored with each sign-in. History
 * without that hash (API logins, sign-ins from before the feature) is ignored.
 */
class SuspiciousLoginService
{
    /** Session key holding the id of this session's sign-in (EndReportedSession). */
    public const string SESSION_KEY = 'synauth_login_attempt';

    private const string COOKIE = 'synauth_device';

    private const float EARTH_RADIUS_KM = 6371.0;

    public function __construct(private GeoIpService $geoIp) {}

    public function isEnabled(): bool
    {
        return (bool) config('synapps.auth.features.suspicious_login', false);
    }

    /**
     * Hash identifying this browser, giving it the cookie first when it has none. Null when off.
     */
    public function deviceHash(): ?string
    {
        if (! $this->isEnabled()) {
            return null;
        }

        $token = request()->cookie(self::COOKIE) ?? request()->attributes->get(self::COOKIE);

        if (! is_string($token) || $token === '') {
            $token = Str::random(40);
            request()->attributes->set(self::COOKIE, $token);
            Cookie::queue(Cookie::forever(self::COOKIE, $token));
        }

        return hash('sha256', $token);
    }

    /**
     * @return array{notify: bool, challenge: bool}
     */
    public function assess(User $user): array
    {
        $deviceHash = $this->deviceHash();

        // A browser the owner once disowned is challenged every time
        if ($deviceHash !== null && LoginAttempt::query()->where('user_id', $user->id)->where('device_hash', $deviceHash)
            ->where('failure_reason', LoginFailureReason::ReportedNotMe->value)->exists()) {
            return ['notify' => true, 'challenge' => true];
        }

        $previous = $deviceHash === null ? null : $this->history($user)->latest('attempted_at')->latest('id')->first();

        // Nothing to compare with: this sign-in becomes the baseline
        if ($previous === null) {
            return ['notify' => false, 'challenge' => false];
        }

        $newDevice = ! $this->history($user)->where('device_hash', $deviceHash)->exists();
        $impossible = $this->isImpossibleTravel($previous);

        return [
            'notify' => $newDevice || $impossible,
            'challenge' => $impossible || ($newDevice && $this->isNewPlace($user)),
        ];
    }

    /**
     * Email the user; a mail failure is reported but never stops the sign-in.
     */
    public function notify(User $user, LoginAttempt $attempt): void
    {
        try {
            $user->notify(new SuspiciousLogin(
                request()->ip(),
                $this->geoIp->countryFor(request()->ip()),
                request()->userAgent(),
                $attempt->id,
            ));
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    /**
     * The owner says a completed sign-in was not them: end it, stop "remember me" restoring it,
     * and block where it came from. Safe to call twice.
     */
    public function report(LoginAttempt $attempt): void
    {
        $user = $attempt->user;

        if (! $attempt->successful || $user === null) {
            return;
        }

        // Also drops it from history(), so its browser and place are unfamiliar again
        $attempt->update(['successful' => false, 'failure_reason' => LoginFailureReason::ReportedNotMe->value]);

        // Laravel keeps one remember token per user, so this cancels "remember me" everywhere
        $user->setRememberToken(Str::random(60));
        $user->saveQuietly();

        if ($attempt->ip_address !== null) {
            BlockedIp::block($attempt->ip_address, now()->addHours((int) config('synapps.auth.suspicious_login.ip_block_hours', 24)));
        }

        app(AuthService::class)->logActivity($user->id, 'login.reported', "Sign-in from {$attempt->ip_address} reported as not the account owner");
    }

    /**
     * @return Builder<LoginAttempt>
     */
    private function history(User $user): Builder
    {
        return LoginAttempt::query()
            ->where('user_id', $user->id)
            ->where('successful', true)
            ->whereNotNull('device_hash');
    }

    /**
     * A country not signed in from before, or a new IP when countries are unknown.
     */
    private function isNewPlace(User $user): bool
    {
        $country = $this->geoIp->countryFor(request()->ip());

        if ($country !== null && $this->history($user)->whereNotNull('country_code')->exists()) {
            return ! $this->history($user)->where('country_code', $country)->exists();
        }

        return ! $this->history($user)->where('ip_address', request()->ip())->exists();
    }

    private function isImpossibleTravel(LoginAttempt $previous): bool
    {
        if ($previous->ip_address === request()->ip() || $previous->attempted_at === null) {
            return false;
        }

        $from = $this->geoIp->locationFor($previous->ip_address);
        $to = $from === null ? null : $this->geoIp->locationFor(request()->ip());

        if ($from === null || $to === null) {
            return false;
        }

        // Great-circle (haversine) distance, less what the two lookups may be off by
        $haversine = sin(deg2rad($to['lat'] - $from['lat']) / 2) ** 2
            + cos(deg2rad($from['lat'])) * cos(deg2rad($to['lat'])) * sin(deg2rad($to['lon'] - $from['lon']) / 2) ** 2;
        $distance = 2 * self::EARTH_RADIUS_KM * asin(min(1.0, sqrt($haversine))) - $from['radius_km'] - $to['radius_km'];
        $hours = max(1.0, $previous->attempted_at->diffInSeconds(now(), true)) / 3600;

        return $distance > 0 && $distance / $hours > (float) config('synapps.auth.suspicious_login.max_speed_kmh', 1000);
    }
}
