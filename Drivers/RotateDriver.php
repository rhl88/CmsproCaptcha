<?php

namespace App\Apps\CmsproCaptcha\Drivers;

use App\Apps\CmsproCaptcha\CaptchaData;
use App\Apps\CmsproCaptcha\Contracts\CaptchaDriverInterface;

class RotateDriver implements CaptchaDriverInterface
{
    private int $size = 160;

    public function generate(array $config): CaptchaData
    {
        // 随机旋转角度（排除接近0的角度）
        do {
            $angle = random_int(-180, 180);
        } while (abs($angle) < 15);

        $key = 'captcha_rotate_' . bin2hex(random_bytes(8));

        // 创建原始正方向的图片
        $sourceImage = $this->createSourceImage($config);

        // 叠加十字箭头标记（指向正上方 = 正确方向），随图片一起旋转
        $this->drawCrossArrow($sourceImage, imagesx($sourceImage));

        // 旋转图片（第3个参数为空白区域填充色，设为白色）
        $whiteBg = imagecolorallocate($sourceImage, 255, 255, 255);
        $rotated = imagerotate($sourceImage, $angle, $whiteBg);
        imagedestroy($sourceImage);

        // 转为正方形输出
        $output = imagecreatetruecolor($this->size, $this->size);
        $bgColor = imagecolorallocate($output, 240, 240, 240);
        imagefill($output, 0, 0, $bgColor);

        $srcW = imagesx($rotated);
        $srcH = imagesy($rotated);
        $dstX = (int) (($this->size - $srcW) / 2);
        $dstY = (int) (($this->size - $srcH) / 2);
        imagecopy($output, $rotated, $dstX, $dstY, 0, 0, $srcW, $srcH);
        imagedestroy($rotated);

        ob_start();
        imagepng($output);
        $imageData = ob_get_clean();
        imagedestroy($output);

        return CaptchaData::create(
            key: $key,
            answer: $angle,
            renderData: [
                'image' => 'data:image/png;base64,' . base64_encode($imageData),
                'hint' => '请旋转图片使十字箭头朝上',
                'size' => $this->size,
            ],
            ttl: (int) ($config['expires_in'] ?? 300),
        );
    }

    public function verify(mixed $answer, mixed $storedData): bool
    {
        if (!is_numeric($answer) || !is_numeric($storedData)) {
            return false;
        }

        $tolerance = 8; // 角度容差 ±8°

        // 用户输入的角度（归一化到 -180~180）
        $userAngle = ((float) $answer % 360 + 360) % 360;
        if ($userAngle > 180) {
            $userAngle -= 360;
        }

        // storedData 是 imagerotate 的角度参数（正值=逆时针）
        // CSS rotate 正值=顺时针，方向相反
        // 因此 CSS rotate(storedData) 正好抵消 imagerotate(storedData)
        // 用户输入角度应接近 storedData
        $targetAngle = (float) $storedData;
        // 归一化目标角度到 -180~180
        $targetAngle = (($targetAngle % 360) + 360) % 360;
        if ($targetAngle > 180) {
            $targetAngle -= 360;
        }

        // 计算圆周最短路径差值
        $diff = abs($userAngle - $targetAngle);
        if ($diff > 180) {
            $diff = 360 - $diff;
        }

        return $diff <= $tolerance;
    }

    public function render(CaptchaData $data): array
    {
        return $data->renderData;
    }

    /**
     * 在原图中心绘制十字箭头标记（指向正上方 = 正确方向）
     *
     * 白色描边 + 红色主体 + 半透明圆形底衬，保证在任意背景图片上均可辨认；
     * 标记随图片一起旋转，用户将箭头转回朝上即完成验证。
     */
    private function drawCrossArrow(\GdImage $image, int $size): void
    {
        $cx = (int) ($size / 2);
        $cy = (int) ($size / 2);

        // 开启 alpha 混合以支持半透明底衬
        imagealphablending($image, true);

        // 半透明白色圆形底衬（提升复杂背景上的辨识度）
        $halo = imagecolorallocatealpha($image, 255, 255, 255, 55);
        imagefilledellipse($image, $cx, $cy, (int) ($size * 0.62), (int) ($size * 0.62), $halo);

        $white = imagecolorallocate($image, 255, 255, 255);
        $red = imagecolorallocate($image, 220, 38, 38);

        // 十字线段（横线 + 竖线，竖线向上延伸至箭头）
        $lines = [
            [$cx, $cy + 26, $cx, $cy - 26],      // 竖线
            [$cx - 16, $cy, $cx + 16, $cy],      // 横线
        ];

        // 箭头三角（顶点朝上）
        $arrowHead = [
            $cx, $cy - 38,
            $cx - 12, $cy - 22,
            $cx + 12, $cy - 22,
        ];

        // 先画粗白色描边层
        imagesetthickness($image, 7);
        foreach ($lines as [$x1, $y1, $x2, $y2]) {
            imageline($image, $x1, $y1, $x2, $y2, $white);
        }
        imagefilledpolygon($image, $arrowHead, $white);

        // 再画细红色主体层
        imagesetthickness($image, 3);
        foreach ($lines as [$x1, $y1, $x2, $y2]) {
            imageline($image, $x1, $y1, $x2, $y2, $red);
        }
        imagefilledpolygon($image, $arrowHead, $red);

        imagesetthickness($image, 1);
    }

    private function createSourceImage(array $config): \GdImage
    {
        // 优先从自定义图片目录随机选取
        $customImage = $this->loadRandomImage($config);
        if ($customImage !== null) {
            return $customImage;
        }

        // 无自定义图片时使用程序生成的方向性图案
        $size = $this->size - 20;
        $image = imagecreatetruecolor($size, $size);

        $bgColor = imagecolorallocate($image, 255, 255, 255);
        imagefill($image, 0, 0, $bgColor);

        $centerX = (int) ($size / 2);
        $centerY = (int) ($size / 2);

        // 绘制方向性图案（箭头/指针）
        $arrowColor = imagecolorallocate($image, 59, 130, 246);
        $darkColor = imagecolorallocate($image, 37, 99, 235);

        // 圆形底座
        imagefilledellipse($image, $centerX, $centerY, $size - 20, $size - 20, $arrowColor);

        // 三角形指针（指向正上方 = 0度）
        $points = [
            $centerX, $centerY - (int) ($size * 0.3),
            $centerX - (int) ($size * 0.15), $centerY + 5,
            $centerX + (int) ($size * 0.15), $centerY + 5,
        ];
        imagefilledpolygon($image, $points, $darkColor);

        // 中心圆点
        imagefilledellipse($image, $centerX, $centerY + 10, 12, 12, $darkColor);

        // 方向文字提示
        $fontFile = __DIR__ . '/../Assets/fonts/captcha.ttf';
        $textColor = imagecolorallocate($image, 255, 255, 255);
        if (file_exists($fontFile)) {
            imagettftext($image, 10, 0, $centerX - 12, $centerY + 28, $textColor, $fontFile, 'TOP');
        }

        return $image;
    }

    /**
     * 从配置的图片目录中随机加载一张图片，裁剪为正方形
     */
    private function loadRandomImage(array $config): ?\GdImage
    {
        $imageDir = $config['rotate_image_dir'] ?? '';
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

        // 裁剪为正方形（取中心区域）
        $outputSize = $this->size - 20;
        $dstImage = imagecreatetruecolor($outputSize, $outputSize);
        $srcW = imagesx($srcImage);
        $srcH = imagesy($srcImage);

        // 取较短边为正方形边长，居中裁切
        $cropSize = min($srcW, $srcH);
        $cropX = (int) (($srcW - $cropSize) / 2);
        $cropY = (int) (($srcH - $cropSize) / 2);

        // 填充白色背景
        $white = imagecolorallocate($dstImage, 255, 255, 255);
        imagefill($dstImage, 0, 0, $white);
        imagecopyresampled($dstImage, $srcImage, 0, 0, $cropX, $cropY, $outputSize, $outputSize, $cropSize, $cropSize);
        imagedestroy($srcImage);

        return $dstImage;
    }
}
