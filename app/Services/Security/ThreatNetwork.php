<?php

namespace App\Services\Security;

use App\Support\SecuritySettings;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * The shared threat network: AbuseIPDB (https://www.abuseipdb.com). Asks how other sites have rated an IP address
 * and reports the ones that attack this sign-in page. Only the IP address, an attack category and a generic note
 * leave the site. Every failure here is ignored: a service outage must never lock the owner out.
 */
class ThreatNetwork
{
    private const BASE = 'https://api.abuseipdb.com/api/v2';

    /** 0 to 100, or null when switched off, not a public address, or the service did not answer. */
    public function score(string $ip): ?int
    {
        if (! SecuritySettings::networkCheck() || ! $this->isPublic($ip)) {
            return null;
        }

        $cached = Cache::get('security.score.'.$ip);
        if ($cached !== null) {
            return $cached;
        }

        $score = $this->ask($ip, SecuritySettings::networkKey())['score'];
        if ($score !== null) {
            Cache::put('security.score.'.$ip, $score, now()->addHours(6));
        }

        return $score;
    }

    /** @return array{score: ?int, error: ?string} */
    public function ask(string $ip, string $key): array
    {
        try {
            $r = Http::withHeaders(['Key' => $key, 'Accept' => 'application/json'])->timeout(4)
                ->get(self::BASE.'/check', ['ipAddress' => $ip, 'maxAgeInDays' => 90]);
            if (! $r->successful()) {
                return ['score' => null, 'error' => (string) ($r->json('errors.0.detail') ?: 'AbuseIPDB answered with error '.$r->status().'.')];
            }
            $score = $r->json('data.abuseConfidenceScore');

            return ['score' => $score === null ? null : (int) $score, 'error' => null];
        } catch (\Throwable $e) {
            return ['score' => null, 'error' => 'AbuseIPDB could not be reached.'];
        }
    }

    public function report(string $ip, int $attempts): bool
    {
        if (! SecuritySettings::networkReport() || ! $this->isPublic($ip)) {
            return false;
        }

        try {
            return Http::withHeaders(['Key' => SecuritySettings::networkKey(), 'Accept' => 'application/json'])->timeout(4)->asForm()
                ->post(self::BASE.'/report', [
                    'ip' => $ip,
                    'categories' => '18,21', // brute force, web application attack
                    'comment' => "Repeated failed logins to a website admin area ($attempts attempts).",
                ])->successful();
        } catch (\Throwable $e) {
            Log::warning('Could not report an address to AbuseIPDB: '.$e->getMessage());

            return false;
        }
    }

    private function isPublic(string $ip): bool
    {
        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
    }
}
