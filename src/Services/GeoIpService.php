<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use MaxMind\Db\Reader;
use Throwable;

/**
 * Country of an IP address for the security logs, as an ISO 3166-1 alpha-2 code ("ID"), and its
 * coordinates for impossible-travel detection (City file, else ipinfo.io).
 *
 * Lookup order: the MaxMind GeoLite2 file (synauth:geoip-update), then Cloudflare's
 * CF-IPCountry header (only when geoip.cloudflare_header says the app is behind Cloudflare, and
 * only for the current request's IP), then ipinfo.io (only when geoip.online_lookup is on;
 * cached per IP). Private/reserved IPs are never looked up, and a failure is just "unknown".
 * Bound as scoped: one request looks each IP up once.
 */
class GeoIpService
{
    private const string COUNTRY_FILE = 'app/geoip/GeoLite2-Country.mmdb';

    /** Has coordinates as well as the country; used while suspicious-login detection is on. */
    private const string CITY_FILE = 'app/geoip/GeoLite2-City.mmdb';

    private const string ONLINE_URL = 'https://ipinfo.io/%s/%s';

    /** ipinfo gives no accuracy radius, so this margin is assumed for each of its answers. */
    private const int ONLINE_RADIUS_KM = 250;

    private const int ONLINE_TIMEOUT_SECONDS = 2;

    private const int ONLINE_CACHE_DAYS = 30;

    private const int ONLINE_FAILURE_CACHE_MINUTES = 60;

    /** @var array<string, string|null> */
    private array $resolved = [];

    private ?Reader $reader = null;

    public function isEnabled(): bool
    {
        return (bool) config('synapps.auth.features.geoip', false);
    }

    /**
     * The file synauth:geoip-update downloads.
     */
    public function databasePath(): string
    {
        return storage_path(config('synapps.auth.features.suspicious_login', false) ? self::CITY_FILE : self::COUNTRY_FILE);
    }

    /**
     * Whether any MaxMind file is in use (Country or City).
     */
    public function hasDatabase(): bool
    {
        return $this->databaseFile() !== null;
    }

    private function databaseFile(): ?string
    {
        // Until the City file is downloaded, an existing Country file still answers countries
        return collect([$this->databasePath(), storage_path(self::COUNTRY_FILE), storage_path(self::CITY_FILE)])
            ->first(fn (string $path): bool => is_file($path));
    }

    public function countryFor(?string $ip): ?string
    {
        if (! $this->canLookUp($ip)) {
            return null;
        }

        if (! array_key_exists($ip, $this->resolved)) {
            $this->resolved[$ip] = $this->fromDatabase($ip) ?? $this->fromCloudflare($ip) ?? $this->fromOnline($ip);
        }

        return $this->resolved[$ip];
    }

    /**
     * Approximate position of an IP; radius_km is how far off it may be.
     *
     * @return array{lat: float, lon: float, radius_km: int}|null
     */
    public function locationFor(?string $ip): ?array
    {
        if (! $this->canLookUp($ip)) {
            return null;
        }

        $location = $this->record($ip)['location'] ?? [];

        if (isset($location['latitude'], $location['longitude'])) {
            return [
                'lat' => (float) $location['latitude'],
                'lon' => (float) $location['longitude'],
                'radius_km' => (int) ($location['accuracy_radius'] ?? 0),
            ];
        }

        $coordinates = explode(',', (string) $this->online($ip, 'loc'));

        if (count($coordinates) !== 2 || ! is_numeric($coordinates[0]) || ! is_numeric($coordinates[1])) {
            return null;
        }

        return ['lat' => (float) $coordinates[0], 'lon' => (float) $coordinates[1], 'radius_km' => self::ONLINE_RADIUS_KM];
    }

    /**
     * @phpstan-assert-if-true string $ip
     */
    private function canLookUp(?string $ip): bool
    {
        return $this->isEnabled() && $ip !== null
            && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
    }

    /**
     * The MaxMind record for an IP, or null without a file or an entry.
     *
     * @return array<array-key, mixed>|null
     */
    private function record(string $ip): ?array
    {
        $path = $this->databaseFile();

        if ($path === null) {
            return null;
        }

        try {
            $this->reader ??= new Reader($path);
            $record = $this->reader->get($ip);
        } catch (Throwable $exception) {
            report($exception);

            return null;
        }

        return is_array($record) ? $record : null;
    }

    private function fromDatabase(string $ip): ?string
    {
        $record = $this->record($ip);
        $code = $record['country']['iso_code'] ?? $record['registered_country']['iso_code'] ?? null;

        return $this->normalise(is_string($code) ? $code : null);
    }

    private function fromCloudflare(string $ip): ?string
    {
        if (! config('synapps.auth.geoip.cloudflare_header', false) || request()->ip() !== $ip) {
            return null;
        }

        return $this->normalise(request()->header('CF-IPCountry'));
    }

    private function fromOnline(string $ip): ?string
    {
        return $this->normalise($this->online($ip, 'country'));
    }

    /**
     * One ipinfo.io field for an IP, cached.
     */
    private function online(string $ip, string $field): ?string
    {
        if (! config('synapps.auth.geoip.online_lookup', false)) {
            return null;
        }

        $cacheKey = 'synauth.geoip.'.($field === 'country' ? '' : $field.'.').$ip;
        $cached = Cache::get($cacheKey);

        if (is_string($cached)) {
            return $cached === '' ? null : $cached;
        }

        try {
            $response = Http::timeout(self::ONLINE_TIMEOUT_SECONDS)->get(sprintf(self::ONLINE_URL, rawurlencode($ip), $field));
            $value = $response->successful() ? trim($response->body()) : '';
        } catch (Throwable $exception) {
            Log::debug('GeoIP online lookup failed', ['ip' => $ip, 'reason' => $exception->getMessage()]);
            $value = '';
        }

        // An empty string marks a failure so a burst from one IP costs one call per hour
        Cache::put(
            $cacheKey,
            $value,
            $value === '' ? now()->addMinutes(self::ONLINE_FAILURE_CACHE_MINUTES) : now()->addDays(self::ONLINE_CACHE_DAYS),
        );

        return $value === '' ? null : $value;
    }

    /**
     * Two capital letters, or null. Drops Cloudflare's "XX" (unknown) and "T1" (Tor).
     */
    private function normalise(?string $code): ?string
    {
        $code = strtoupper(trim((string) $code));

        return preg_match('/^[A-Z]{2}$/', $code) === 1 && $code !== 'XX' ? $code : null;
    }
}
