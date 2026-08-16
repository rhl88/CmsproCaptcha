<?php

namespace App\Apps\CmsproCaptcha\Storages;

use App\Apps\CmsproCaptcha\Contracts\StorageInterface;
use Illuminate\Support\Facades\Session;

class SessionStorage implements StorageInterface
{
    private const SESSION_PREFIX = 'captcha_';

    public function store(string $key, array $data, int $ttl): void
    {
        Session::put(self::SESSION_PREFIX . $key, $data);
    }

    public function get(string $key): ?array
    {
        $data = Session::get(self::SESSION_PREFIX . $key);

        return is_array($data) ? $data : null;
    }

    public function delete(string $key): void
    {
        Session::forget(self::SESSION_PREFIX . $key);
    }

    public function incrementAttempts(string $key): int
    {
        $sessionKey = self::SESSION_PREFIX . $key;
        $attempts = (int) Session::get($sessionKey . '_attempts', 0);
        $attempts += 1;
        Session::put($sessionKey . '_attempts', $attempts);

        return $attempts;
    }
}
