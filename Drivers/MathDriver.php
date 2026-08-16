<?php

namespace App\Apps\CmsproCaptcha\Drivers;

use App\Apps\CmsproCaptcha\CaptchaData;
use App\Apps\CmsproCaptcha\Contracts\CaptchaDriverInterface;

class MathDriver implements CaptchaDriverInterface
{
    public function generate(array $config): CaptchaData
    {
        $difficulty = $config['math_difficulty'] ?? 'easy';
        $width = max((int) ($config['image_width'] ?? 120), 80);
        $height = max((int) ($config['image_height'] ?? 40), 30);
        $fontSize = max((int) ($config['font_size'] ?? 20), 12);
        $noiseLevel = $config['noise_level'] ?? 'medium';

        // 生成算式
        if ($difficulty === 'hard') {
            $a = random_int(10, 99);
            $b = random_int(10, 99);
        } else {
            $a = random_int(1, 9);
            $b = random_int(1, 9);
        }

        // 随机加减法，确保结果非负
        $operator = random_int(0, 1) === 0 ? '+' : '-';
        if ($operator === '-' && $a < $b) {
            [$a, $b] = [$b, $a];
        }

        $question = "{$a} {$operator} {$b} = ?";
        $answer = (string) ($operator === '+' ? $a + $b : $a - $b);
        $key = 'captcha_math_' . bin2hex(random_bytes(8));

        // 绘制算式图片
        $image = imagecreatetruecolor($width, $height);
        $bgColor = $this->randomLightColor($image);
        imagefill($image, 0, 0, $bgColor);
        $this->drawNoise($image, $width, $height, $noiseLevel);
        $this->drawMathText($image, $question, $width, $height, $fontSize);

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
                'question' => $question,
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

        return trim($answer) === $storedData;
    }

    public function render(CaptchaData $data): array
    {
        return $data->renderData;
    }

    private function randomLightColor(\GdImage $image): int
    {
        return imagecolorallocate($image, random_int(200, 255), random_int(200, 255), random_int(200, 255));
    }

    private function drawNoise(\GdImage $image, int $w, int $h, string $level): void
    {
        $count = match ($level) {
            'low' => 2,
            'high' => 8,
            default => 4,
        };
        for ($i = 0; $i < $count; $i++) {
            $c = imagecolorallocate($image, random_int(100, 200), random_int(100, 200), random_int(100, 200));
            imageline($image, random_int(0, $w), random_int(0, $h), random_int(0, $w), random_int(0, $h), $c);
        }
    }

    private function drawMathText(\GdImage $image, string $text, int $w, int $h, int $size): void
    {
        $fontFile = __DIR__ . '/../Assets/fonts/captcha.ttf';
        $color = imagecolorallocate($image, random_int(0, 80), random_int(0, 80), random_int(0, 80));

        if (file_exists($fontFile)) {
            $box = imagettfbbox($size, 0, $fontFile, $text);
            $textWidth = isset($box[2]) ? abs($box[2] - $box[0]) : strlen($text) * $size * 0.6;
            $x = (int) (($w - $textWidth) / 2);
            $y = (int) (($h + $size) / 2);
            imagettftext($image, $size, 0, $x, $y, $color, $fontFile, $text);
        } else {
            $x = (int) (($w - strlen($text) * $size * 0.6) / 2);
            $y = (int) (($h + $size / 2) / 2);
            imagestring($image, 5, $x, $y, $text, $color);
        }
    }
}
