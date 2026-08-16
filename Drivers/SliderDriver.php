<?php

namespace App\Apps\CmsproCaptcha\Drivers;

use App\Apps\CmsproCaptcha\CaptchaData;
use App\Apps\CmsproCaptcha\Contracts\CaptchaDriverInterface;

class SliderDriver implements CaptchaDriverInterface
{
    private int $width = 280;
    private int $height = 180;
    private int $slotSize = 44;
    private int $slotRadius = 6;

    public function generate(array $config): CaptchaData
    {
        // 缺口的 x 坐标（正确答案）
        $slotX = random_int($this->slotSize + 10, $this->width - $this->slotSize * 2);
        // 缺口的 y 坐标（告诉前端滑块的垂直位置）
        $slotY = random_int(20, $this->height - $this->slotSize - 20);

        $key = 'captcha_slider_' . bin2hex(random_bytes(8));

        // 创建背景图
        $bgImage = $this->createBackgroundImage($config);

        // 在背景图上绘制缺口区域标记
        $this->drawSlotShape($bgImage, $slotX, $slotY);

        // 创建滑块图（从背景图裁剪对应区域）
        $sliderImage = imagecreatetruecolor($this->slotSize, $this->slotSize);
        imagealphablending($sliderImage, false);
        imagesavealpha($sliderImage, true);
        $transparent = imagecolorallocatealpha($sliderImage, 0, 0, 0, 127);
        imagefill($sliderImage, 0, 0, $transparent);
        imagecopy($sliderImage, $bgImage, 0, 0, $slotX, $slotY, $this->slotSize, $this->slotSize);

        // 给滑块添加边框效果
        $shadowColor = imagecolorallocate($sliderImage, 60, 60, 60);
        imagerectangle($sliderImage, 0, 0, $this->slotSize - 1, $this->slotSize - 1, $shadowColor);

        // 输出两张图为 base64
        ob_start();
        imagepng($bgImage);
        $bgData = ob_get_clean();
        imagedestroy($bgImage);

        ob_start();
        imagepng($sliderImage);
        $sliderData = ob_get_clean();
        imagedestroy($sliderImage);

        return CaptchaData::create(
            key: $key,
            answer: $slotX,
            renderData: [
                'bg_image' => 'data:image/png;base64,' . base64_encode($bgData),
                'slider_image' => 'data:image/png;base64,' . base64_encode($sliderData),
                'slider_y' => $slotY,
                'width' => $this->width,
                'height' => $this->height,
            ],
            ttl: (int) ($config['expires_in'] ?? 300),
        );
    }

    public function verify(mixed $answer, mixed $storedData): bool
    {
        if (!is_numeric($answer) || !is_numeric($storedData)) {
            return false;
        }

        $tolerance = 5; // 容差 ±5px

        return abs((float) $answer - (float) $storedData) <= $tolerance;
    }

    public function render(CaptchaData $data): array
    {
        return $data->renderData;
    }

    private function createBackgroundImage(array $config): \GdImage
    {
        // 优先从自定义图片目录随机选取
        $customImage = $this->loadRandomImage($config);
        if ($customImage !== null) {
            return $customImage;
        }

        // 无自定义图片时使用程序生成背景
        $image = imagecreatetruecolor($this->width, $this->height);

        // 渐变背景色
        $r1 = random_int(180, 230);
        $g1 = random_int(190, 235);
        $b1 = random_int(200, 240);
        $color1 = imagecolorallocate($image, $r1, $g1, $b1);
        imagefill($image, 0, 0, $color1);

        // 添加网格线纹理
        $lineColor = imagecolorallocatealpha($image, 255, 255, 255, 60);
        for ($i = 0; $i < $this->width; $i += 20) {
            imageline($image, $i, 0, $i, $this->height, $lineColor);
        }
        for ($j = 0; $j < $this->height; $j += 20) {
            imageline($image, 0, $j, $this->width, $j, $lineColor);
        }

        // 随机圆点装饰
        for ($i = 0; $i < 15; $i++) {
            $dotColor = imagecolorallocatealpha($image, random_int(100, 200), random_int(100, 200), random_int(100, 200), 80);
            $cx = random_int(5, $this->width - 5);
            $cy = random_int(5, $this->height - 5);
            $cr = random_int(3, 12);
            imagefilledellipse($image, $cx, $cy, $cr, $cr, $dotColor);
        }

        return $image;
    }

    /**
     * 从配置的图片目录中随机加载一张图片，缩放裁剪到目标尺寸
     */
    private function loadRandomImage(array $config): ?\GdImage
    {
        $imageDir = $config['slider_image_dir'] ?? '';
        if (empty($imageDir) || !is_dir($imageDir)) {
            return null;
        }

        // 扫描支持的图片文件
        $extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $files = [];
        foreach ($extensions as $ext) {
            $found = glob(rtrim($imageDir, '/\\') . DIRECTORY_SEPARATOR . '*.' . $ext);
            if ($found) {
                $files = array_merge($files, $found);
            }
        }

        if (empty($files)) {
            return null;
        }

        // 随机选一张
        $selected = $files[array_rand($files)];
        $info = @getimagesize($selected);
        if (!$info) {
            return null;
        }

        // 根据类型加载
        $srcImage = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($selected),
            IMAGETYPE_PNG => @imagecreatefrompng($selected),
            IMAGETYPE_GIF => @imagecreatefromgif($selected),
            default => null,
        };

        if ($srcImage === false || $srcImage === null) {
            return null;
        }

        // 缩放裁剪到目标尺寸（居中裁切）
        $dstImage = imagecreatetruecolor($this->width, $this->height);
        $srcW = imagesx($srcImage);
        $srcH = imagesy($srcImage);

        // 计算等比缩放后能覆盖目标区域的尺寸
        $scale = max($this->width / $srcW, $this->height / $srcH);
        $newW = (int) ($srcW * $scale);
        $newH = (int) ($srcH * $scale);

        // 居中偏移
        $offsetX = (int) (($this->width - $newW) / 2);
        $offsetY = (int) (($this->height - $newH) / 2);

        // 填充白色背景（防止透明图片）
        $white = imagecolorallocate($dstImage, 255, 255, 255);
        imagefill($dstImage, 0, 0, $white);
        imagecopyresampled($dstImage, $srcImage, $offsetX, $offsetY, 0, 0, $newW, $newH, $srcW, $srcH);
        imagedestroy($srcImage);

        return $dstImage;
    }

    private function drawSlotShape(\GdImage $image, int $x, int $y): void
    {
        $s = $this->slotSize;

        // 在背景上绘制缺口遮罩
        $maskColor = imagecolorallocatealpha($image, 0, 0, 0, 80);
        imagefilledrectangle($image, $x, $y, $x + $s - 1, $y + $s - 1, $maskColor);

        // 缺口边框
        $borderColor = imagecolorallocate($image, 80, 80, 80);
        imagerectangle($image, $x, $y, $x + $s - 1, $y + $s - 1, $borderColor);

        // 内部圆形提示
        $innerColor = imagecolorallocatealpha($image, 255, 255, 255, 100);
        imagefilledellipse($image, $x + (int) ($s / 2), $y + (int) ($s / 2), $s - 10, $s - 10, $innerColor);
    }
}
