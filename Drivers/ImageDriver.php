<?php

namespace App\Apps\CmsproCaptcha\Drivers;

use App\Apps\CmsproCaptcha\CaptchaData;
use App\Apps\CmsproCaptcha\Contracts\CaptchaDriverInterface;

class ImageDriver implements CaptchaDriverInterface
{
    /** 易混淆字符排除列表 */
    private const EXCLUDE_CHARS = ['0', 'O', 'o', '1', 'I', 'i', 'L', 'l'];

    /** 可用字符集 */
    private const CHARS = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    public function generate(array $config): CaptchaData
    {
        $length = min(max((int) ($config['length'] ?? 4), 2), 6);
        $width = max((int) ($config['image_width'] ?? 120), 80);
        $height = max((int) ($config['image_height'] ?? 40), 30);
        $fontSize = max((int) ($config['font_size'] ?? 20), 12);
        $noiseLevel = $config['noise_level'] ?? 'medium';

        // 生成随机字符
        $chars = $this->generateChars($length);

        // 存储答案始终与图片实际绘制的字符一致，
        // 大小写差异统一在校验阶段（CaptchaService）按 case_sensitive 归一处理，
        // 避免「图上大写、库里小写」导致日志排查与显示对不上。
        $answer = $chars;

        // 生成唯一标识
        $key = 'captcha_img_' . bin2hex(random_bytes(8));

        // 创建画布
        $image = imagecreatetruecolor($width, $height);

        // 设置背景色（浅色随机）
        $bgColor = $this->randomLightColor($image);
        imagefill($image, 0, 0, $bgColor);

        // 绘制干扰元素
        $this->drawNoise($image, $width, $height, $noiseLevel);

        // 绘制文字
        $this->drawText($image, $chars, $width, $height, $fontSize);

        // 输出为 base64
        ob_start();
        imagepng($image);
        $imageData = ob_get_clean();
        imagedestroy($image);

        $base64 = 'data:image/png;base64,' . base64_encode($imageData);

        return CaptchaData::create(
            key: $key,
            answer: $answer,
            renderData: [
                'image' => $base64,
                'width' => $width,
                'height' => $height,
            ],
            ttl: (int) ($config['expires_in'] ?? 300),
        );
    }

    /**
     * 校验用户答案。
     *
     * 大小写归一由 CaptchaService 依据 case_sensitive 配置在调用前完成：
     * - 不区分大小写（case_sensitive=0）：服务层把用户输入与存储答案统一转小写后比较；
     * - 区分大小写（case_sensitive=1）：两者均不做转换，严格比较。
     *
     * 生成阶段存储的答案始终与图片绘制的字符一致，故此处的比较基准是「图上所见字符」。
     * 驱动内不再自行转小写，避免无视 case_sensitive 配置导致开关失效。
     */
    public function verify(mixed $answer, mixed $storedData): bool
    {
        if (!is_string($answer) || !is_string($storedData)) {
            return false;
        }

        return trim($answer) === trim($storedData);
    }

    public function render(CaptchaData $data): array
    {
        return $data->renderData;
    }

    private function generateChars(int $length): string
    {
        $available = str_replace(self::EXCLUDE_CHARS, '', self::CHARS);
        $result = '';
        $max = strlen($available) - 1;

        for ($i = 0; $i < $length; $i++) {
            $result .= $available[random_int(0, $max)];
        }

        return $result;
    }

    private function randomLightColor(\GdImage $image): int
    {
        $r = random_int(200, 255);
        $g = random_int(200, 255);
        $b = random_int(200, 255);

        return imagecolorallocate($image, $r, $g, $b);
    }

    private function drawNoise(\GdImage $image, int $width, int $height, string $level): void
    {
        $lineCount = match ($level) {
            'low' => 2,
            'high' => 8,
            default => 4,
        };

        for ($i = 0; $i < $lineCount; $i++) {
            $color = imagecolorallocate($image, random_int(100, 200), random_int(100, 200), random_int(100, 200));
            imageline($image, random_int(0, $width), random_int(0, $height), random_int(0, $width), random_int(0, $height), $color);
        }

        $pixelCount = match ($level) {
            'low' => 30,
            'high' => 150,
            default => 80,
        };

        for ($i = 0; $i < $pixelCount; $i++) {
            $color = imagecolorallocate($image, random_int(0, 150), random_int(0, 150), random_int(0, 150));
            imagesetpixel($image, random_int(0, $width), random_int(0, $height), $color);
        }
    }

    private function drawText(\GdImage $image, string $text, int $width, int $height, int $fontSize): void
    {
        $fontFile = __DIR__ . '/../Assets/fonts/captcha.ttf';

        $textLen = mb_strlen($text);
        $xOffset = (int) (($width - $textLen * $fontSize * 0.7) / 2);
        $yOffset = (int) (($height + $fontSize) / 2);

        for ($i = 0; $i < $textLen; $i++) {
            $char = mb_substr($text, $i, 1);
            $color = imagecolorallocate($image, random_int(0, 100), random_int(0, 100), random_int(0, 100));
            $x = $xOffset + (int) ($i * $fontSize * 0.75) + random_int(-3, 3);
            $y = $yOffset + random_int(-5, 5);

            if (file_exists($fontFile)) {
                imagettftext($image, $fontSize, random_int(-15, 15), $x, $y, $color, $fontFile, $char);
            } else {
                imagestring($image, 5, $x, $y - 10, $char, $color);
            }
        }
    }
}
