<?php

namespace App\Apps\CmsproCaptcha\Drivers;

use App\Apps\CmsproCaptcha\CaptchaData;
use App\Apps\CmsproCaptcha\Contracts\CaptchaDriverInterface;

class ChineseDriver implements CaptchaDriverInterface
{
    /** 常用中文汉字库 */
    private const CHINESE_CHARS = '
       的一是不了在人有我他这个们中来上大为和国地到以说时要就出会也那生能对子自于得而多其后然事着你所里无又心去者之行学如么家可为日她其开方从想年现在将最动前已面三却二经同天这样美长更都一样用只还道法此起看把进被没什意思身何让向呢啊但些因把如结果呢
        京东南西北春夏秋冬风花雪月山水云龙凤鹤虎马牛羊鸡犬猪鱼鸟虫草木竹兰梅菊松柏桃李杏梨苹果香蕉葡萄西瓜番茄土豆白菜萝卜菠菜芹菜茄子豆角辣椒葱姜蒜鸡蛋牛奶面包米饭面条饺子包子馒头火锅烧烤火锅
        金木水火土雷雨电阳光月星天地江河湖海山峰岭谷平原沙漠海洋岛屿城市乡村学校医院银行商店公园广场车站机场码头港口桥梁道路街道楼房房屋门窗桌椅床柜沙发电视冰箱空调洗衣机电脑手机电话网络软件硬件系统数据信息安全密码账号登录注册验证
        快乐高兴幸福美好和平友谊爱情亲情友情师生同事邻居朋友伙伴团队集体国家民族社会历史文化科学艺术音乐舞蹈绘画书法诗词歌赋文章小说故事童话寓言神话传说传奇英雄模范榜样先锋旗帜标志符号图案色彩红橙黄绿青蓝紫黑白灰
        春夏秋冬晨午晚夜黎明黄昏清晨正午傍晚午夜今天明天后天昨天前天大后天本周上周下周本月上季度下半年年初年底春节元宵清明端午中秋国庆劳动儿童妇女母亲父亲教师护士医生警察消防军人战士工人农民商人学生老师教授专家工程师设计师程序员经理老板总裁董事长
    ';

    private array $charList = [];

    public function generate(array $config): CaptchaData
    {
        $this->initCharList();

        $length = min(max((int) ($config['length'] ?? 4), 2), 4);
        $width = max((int) ($config['image_width'] ?? 140), 100);
        $height = max((int) ($config['image_height'] ?? 50), 36);
        $fontSize = max((int) ($config['font_size'] ?? 22), 14);
        $noiseLevel = $config['noise_level'] ?? 'medium';

        // 随机选取汉字
        $chars = $this->pickChars($length);
        $answer = implode('', $chars);
        $key = 'captcha_cn_' . bin2hex(random_bytes(8));

        // 绘制图片
        $image = imagecreatetruecolor($width, $height);
        $bgColor = imagecolorallocate($image, random_int(220, 255), random_int(220, 255), random_int(220, 255));
        imagefill($image, 0, 0, $bgColor);
        $this->drawNoise($image, $width, $height, $noiseLevel);
        $this->drawChineseText($image, $chars, $width, $height, $fontSize);

        ob_start();
        imagepng($image);
        $imageData = ob_get_clean();
        imagedestroy($image);

        return CaptchaData::create(
            key: $key,
            answer: $answer,
            renderData: [
                'image' => 'data:image/png;base64,' . base64_encode($imageData),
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

    private function initCharList(): void
    {
        if (!empty($this->charList)) {
            return;
        }

        $this->charList = preg_split('/(?=\X)/u', trim(self::CHINESE_CHARS));
        $this->charList = array_filter($this->charList, fn($c) => preg_match('/\p{Han}/u', $c));
        $this->charList = array_values($this->charList);
    }

    private function pickChars(int $count): array
    {
        $result = [];
        $max = count($this->charList) - 1;

        for ($i = 0; $i < $count; $i++) {
            $result[] = $this->charList[random_int(0, $max)];
        }

        return $result;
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
        $pixelCount = match ($level) {
            'low' => 30,
            'high' => 150,
            default => 80,
        };
        for ($i = 0; $i < $pixelCount; $i++) {
            $c = imagecolorallocate($image, random_int(0, 150), random_int(0, 150), random_int(0, 150));
            imagesetpixel($image, random_int(0, $w), random_int(0, $h), $c);
        }
    }

    private function drawChineseText(\GdImage $image, array $chars, int $w, int $h, int $size): void
    {
        $fontFile = __DIR__ . '/../Assets/fonts/captcha.ttf';
        $totalWidth = count($chars) * $size;
        $xStart = (int) (($w - $totalWidth) / 2);
        $yBase = (int) (($h + $size) / 2);

        foreach ($chars as $i => $char) {
            $color = imagecolorallocate($image, random_int(0, 100), random_int(0, 100), random_int(0, 100));
            $x = $xStart + (int) ($i * $size * 0.85) + random_int(-2, 2);
            $y = $yBase + random_int(-4, 4);

            if (file_exists($fontFile)) {
                imagettftext($image, $size, random_int(-10, 10), $x, $y, $color, $fontFile, $char);
            }
        }
    }
}
