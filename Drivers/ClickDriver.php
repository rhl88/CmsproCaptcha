<?php

namespace App\Apps\CmsproCaptcha\Drivers;

use App\Apps\CmsproCaptcha\CaptchaData;
use App\Apps\CmsproCaptcha\Contracts\CaptchaDriverInterface;

class ClickDriver implements CaptchaDriverInterface
{
    private const CHINESE_CHARS = '的一是在不了有人这中大来上国个到说时要以会他那生能对她子自过而去着也下与如 into地心然而所里其你用都却被何呢吧关于让则从向最动还又把经此件给种加更方面但解信现新前已无又被次因些只话日再真对将意接二明使主由或并月公当动同行所';

    private const BG_COLORS = [
        [240, 248, 255], [245, 245, 220], [230, 230, 250],
        [255, 240, 245], [240, 255, 240], [255, 250, 240],
    ];

    private const TEXT_COLORS = [
        [30, 30, 30], [50, 50, 150], [150, 30, 30],
        [30, 120, 30], [120, 30, 120],
    ];

    private int $imgWidth = 280;
    private int $imgHeight = 180;

    public function generate(array $config): CaptchaData
    {
        $targetCount = min(max((int) ($config['length'] ?? 4), 2), 5);
        $totalChars = $targetCount + 3;

        // 选取所有要显示的字符
        $allChars = $this->pickChars($totalChars);
        shuffle($allChars);

        // 选定目标字符（用户需要点击的顺序）
        $targetChars = array_slice($allChars, 0, $targetCount);
        $targetText = implode('、', $targetChars);

        // 为每个字符分配随机位置
        $positions = [];
        $padding = 35;
        foreach ($allChars as $char) {
            $positions[] = [
                'char' => $char,
                'x' => random_int($padding, $this->imgWidth - $padding),
                'y' => random_int($padding, $this->imgHeight - $padding),
                'is_target' => in_array($char, $targetChars),
            ];
        }

        // 正确答案为目标字符按顺序排列的位置坐标
        $answer = [];
        foreach ($targetChars as $tc) {
            foreach ($positions as $pos) {
                if ($pos['char'] === $tc && $pos['is_target']) {
                    $answer[] = ['x' => $pos['x'], 'y' => $pos['y']];
                    break;
                }
            }
        }

        $key = 'captcha_click_' . bin2hex(random_bytes(8));

        // 绘制图片
        $image = imagecreatetruecolor($this->imgWidth, $this->imgHeight);
        $bgRgb = self::BG_COLORS[array_rand(self::BG_COLORS)];
        $bgColor = imagecolorallocate($image, ...$bgRgb);
        imagefill($image, 0, 0, $bgColor);

        // 绘制边框
        $borderColor = imagecolorallocate($image, 180, 180, 180);
        imagerectangle($image, 0, 0, $this->imgWidth - 1, $this->imgHeight - 1, $borderColor);

        // 绘制每个字符
        $fontFile = __DIR__ . '/../Assets/fonts/captcha.ttf';
        foreach ($positions as $pos) {
            $textRgb = self::TEXT_COLORS[array_rand(self::TEXT_COLORS)];
            $textColor = imagecolorallocate($image, ...$textRgb);
            $fontSize = random_int(18, 24);

            if (file_exists($fontFile)) {
                $box = imagettfbbox($fontSize, 0, $fontFile, $pos['char']);
                $charW = isset($box[2]) ? abs($box[2] - $box[0]) : 20;
                $charH = isset($box[5]) ? abs($box[5] - $box[1]) : 20;
                imagettftext($image, $fontSize, 0, $pos['x'] - (int) ($charW / 2), $pos['y'] + (int) ($charH / 3), $textColor, $fontFile, $pos['char']);
            }
        }

        ob_start();
        imagepng($image);
        $imageData = ob_get_clean();
        imagedestroy($image);

        return CaptchaData::create(
            key: $key,
            answer: $answer,
            renderData: [
                'image' => 'data:image/png;base64,' . base64_encode($imageData),
                'target_text' => '请依次点击：' . $targetText,
                'width' => $this->imgWidth,
                'height' => $this->imgHeight,
            ],
            ttl: (int) ($config['expires_in'] ?? 300),
        );
    }

    public function verify(mixed $answer, mixed $storedData): bool
    {
        // 兼容前端传入的 JSON 字符串
        if (is_string($answer)) {
            $decoded = json_decode($answer, true);
            if (is_array($decoded)) {
                $answer = $decoded;
            }
        }

        if (!is_array($answer) || !is_array($storedData)) {
            return false;
        }

        $tolerance = 20; // 坐标容差 ±20px（字符点击范围较宽）

        if (count($answer) !== count($storedData)) {
            return false;
        }

        foreach ($answer as $i => $point) {
            $expected = $storedData[$i] ?? null;
            if (!$expected) {
                return false;
            }

            $dx = abs(($point['x'] ?? 0) - ($expected['x'] ?? 0));
            $dy = abs(($point['y'] ?? 0) - ($expected['y'] ?? 0));

            if ($dx > $tolerance || $dy > $tolerance) {
                return false;
            }
        }

        return true;
    }

    public function render(CaptchaData $data): array
    {
        return $data->renderData;
    }

    private function pickChars(int $count): array
    {
        $chars = preg_split('/(?=\X)/u', self::CHINESE_CHARS);
        $chars = array_filter($chars, fn($c) => preg_match('/\p{Han}/u', $c));
        $chars = array_values(array_unique($chars));
        $result = [];
        $max = count($chars) - 1;

        for ($i = 0; $i < $count; $i++) {
            $result[] = $chars[random_int(0, $max)];
        }

        return $result;
    }
}
