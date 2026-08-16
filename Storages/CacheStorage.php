<?php

namespace App\Apps\CmsproCaptcha\Storages;

use App\Apps\CmsproCaptcha\Contracts\StorageInterface;
use Illuminate\Support\Facades\Cache;

class CacheStorage implements StorageInterface
{
    private const CACHE_PREFIX = 'captcha:';

    public function store(string $key, array $data, int $ttl): void
    {
        Cache::put(self::CACHE_PREFIX . $key, $data, $ttl);
    }

    public function get(string $key): ?array
    {
        $data = Cache::get(self::CACHE_PREFIX . $key);

        return is_array($data) ? $data : null;
    }

    public function delete(string $key): void
    {
        Cache::forget(self::CACHE_PREFIX . $key);
    }

    public function incrementAttempts(string $key): int
    {
        $cacheKey = self::CACHE_PREFIX . $key . ':attempts';
        $attempts = (int) Cache::get($cacheKey, 0);
        $attempts += 1;
        Cache::put($cacheKey, $attempts, 3600);

        return $attempts;
    }
}
