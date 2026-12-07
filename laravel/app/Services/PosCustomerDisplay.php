<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Carbon;

final class PosCustomerDisplay
{
    private const TTL_MINUTES = 720;
    private const ACTIVE_STALE_SECONDS = 180;
    private const COMPLETED_DISPLAY_SECONDS = 60;

    private function key(string $token): string
    {
        return 'pos-customer-display:'.hash('sha256', $token);
    }

    public function open(int $owner): string
    {
        $token = bin2hex(random_bytes(32));
        Cache::put($this->key($token), [
            'owner' => $owner,
            'enabled' => false,
            'phase' => 'idle',
            'version' => 0,
            'items' => [],
            'currency' => 'S/',
            'total' => 0,
            'customer' => null,
            'loyalty' => 0,
            'updated_at' => now()->toIso8601String(),
        ], now()->addMinutes(self::TTL_MINUTES));

        return $token;
    }

    public function publish(string $token, int $owner, array $payload): bool
    {
        $key = $this->key($token);
        $current = Cache::get($key);
        abort_unless(is_array($current) && (int) $current['owner'] === $owner, 404);
        if ((int) $payload['version'] <= (int) ($current['version'] ?? 0)) {
            return false;
        }

        Cache::put($key, [
            'owner' => $owner,
            'enabled' => true,
            'phase' => $payload['phase'],
            'version' => (int) $payload['version'],
            'items' => $payload['items'],
            'currency' => $payload['currency'],
            'total' => (float) $payload['total'],
            'customer' => $payload['customer'] ?: null,
            'loyalty' => (int) $payload['loyalty'],
            'updated_at' => now()->toIso8601String(),
        ], now()->addMinutes(self::TTL_MINUTES));

        return true;
    }

    public function close(string $token, int $owner): int
    {
        $key = $this->key($token);
        $current = Cache::get($key);
        abort_unless(is_array($current) && (int) $current['owner'] === $owner, 404);
        $version = (int) ($current['version'] ?? 0) + 1;
        Cache::put($key, [
            'owner' => $owner, 'enabled' => false, 'phase' => 'idle',
            'version' => $version,
            'items' => [], 'currency' => $current['currency'] ?? 'S/', 'total' => 0,
            'customer' => null, 'loyalty' => 0, 'updated_at' => now()->toIso8601String(),
        ], now()->addMinutes(self::TTL_MINUTES));

        return $version;
    }

    public function publicState(string $token): ?array
    {
        $state = Cache::get($this->key($token));
        if (! is_array($state)) {
            return null;
        }

        $staleAfter = ($state['phase'] ?? null) === 'completed'
            ? self::COMPLETED_DISPLAY_SECONDS
            : self::ACTIVE_STALE_SECONDS;
        $updatedAt = isset($state['updated_at']) ? Carbon::parse($state['updated_at']) : now()->subSeconds($staleAfter + 1);
        if (($state['enabled'] ?? false) && $updatedAt->diffInSeconds(now()) >= $staleAfter) {
            $state = [
                ...$state,
                'enabled' => false,
                'phase' => 'idle',
                'version' => (int) ($state['version'] ?? 0) + 1,
                'items' => [],
                'total' => 0,
                'customer' => null,
                'loyalty' => 0,
                'updated_at' => now()->toIso8601String(),
            ];
            Cache::put($this->key($token), $state, now()->addMinutes(self::TTL_MINUTES));
        }

        unset($state['owner']);

        return $state;
    }
}
