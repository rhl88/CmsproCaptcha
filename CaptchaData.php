<?php

namespace App\Apps\CmsproCaptcha;

class CaptchaData
{
    public function __construct(
        public readonly string $key,
        public readonly mixed $answer,
        public readonly array $renderData = [],
        public readonly int $expiresAt = 0,
    ) {}

    public static function create(string $key, mixed $answer, array $renderData = [], int $ttl = 300): self
    {
        return new self(
            key: $key,
            answer: $answer,
            renderData: $renderData,
            expiresAt: time() + $ttl,
        );
    }

    public function isExpired(): bool
    {
        return time() > $this->expiresAt;
    }
}
