<?php

namespace App\Apps\CmsproCaptcha\Contracts;

interface StorageInterface
{
    /**
     * 存储验证码数据
     */
    public function store(string $key, array $data, int $ttl): void;

    /**
     * 获取验证码数据
     *
     * @return array|null 存储的数据数组，不存在返回 null
     */
    public function get(string $key): ?array;

    /**
     * 删除验证码数据
     */
    public function delete(string $key): void;

    /**
     * 递增尝试次数并返回当前值
     */
    public function incrementAttempts(string $key): int;
}
