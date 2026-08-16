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
        $caseSensitive = (bool) ($config['case_sensitive'] ?? false);

        // 生成随机字符
        $chars = $this->generateChars($length);
        $answer = $caseSensitive ? $chars : strtolower($chars);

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

    public function verify(mixed $answer, mixed $storedData): bool
    {
        if (!is_string($answer) || !is_string($storedData)) {
            return false;
        }

        return strtolower(trim($answer)) === strtolower($storedData);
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
