<?php

namespace App\Apps\CmsproCaptcha\Drivers;

use App\Apps\CmsproCaptcha\CaptchaData;
use App\Apps\CmsproCaptcha\Contracts\CaptchaDriverInterface;

class ClickButtonDriver implements CaptchaDriverInterface
{
    public function generate(array $config): CaptchaData
    {
        $key = 'captcha_clickbtn_' . bin2hex(random_bytes(8));

        return CaptchaData::create(
            key: $key,
            answer: 'clicked',
            renderData: [
                'type' => 'click_button',
                'message' => '点击按钮完成验证',
            ],
            ttl: (int) ($config['expires_in'] ?? 300),
        );
    }

    public function verify(mixed $answer, mixed $storedData): bool
    {
        // 点击按钮验证码始终通过
        return true;
    }

    public function render(CaptchaData $data): array
    {
        return $data->renderData;
    }
}
