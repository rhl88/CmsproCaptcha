<?php

namespace App\Apps\CmsproCaptcha;

use App\Apps\CmsproCaptcha\Contracts\CaptchaDriverInterface;
use App\Apps\CmsproCaptcha\Contracts\StorageInterface;
use App\Models\ConfigItem;
use Illuminate\Support\Facades\Log;

class CaptchaService
{
    /** 驱动映射表 */
    private const DRIVER_MAP = [
        'image' => \App\Apps\CmsproCaptcha\Drivers\ImageDriver::class,
        'math' => \App\Apps\CmsproCaptcha\Drivers\MathDriver::class,
        'chinese' => \App\Apps\CmsproCaptcha\Drivers\ChineseDriver::class,
        'click' => \App\Apps\CmsproCaptcha\Drivers\ClickDriver::class,
        'slider' => \App\Apps\CmsproCaptcha\Drivers\SliderDriver::class,
        'rotate' => \App\Apps\CmsproCaptcha\Drivers\RotateDriver::class,
        'click_button' => \App\Apps\CmsproCaptcha\Drivers\ClickButtonDriver::class,
    ];

    private StorageInterface $storage;

    public function __construct()
    {
        $this->storage = $this->resolveStorage();
    }

    /**
     * 生成验证码
     *
     * @param string|null $driver 前端指定的验证码模式，为空时使用后台默认配置
     */
    public function generate(?string $driver = null): array
    {
        $config = $this->getConfig();

        // 前端指定模式时优先使用，无效则回退到默认配置
        $activeDriver = $driver && isset(self::DRIVER_MAP[$driver]) ? $driver : $config['driver'];

        $driverInstance = $this->resolveDriver($activeDriver);

        // 生成唯一标识
        $key = 'captcha_' . bin2hex(random_bytes(16));

        // 通过驱动生成验证码数据
        $data = $driverInstance->generate($config);

        // 构建存储数据
        $storeData = [
            'answer' => $data->answer,
            'type' => $activeDriver,
            'expires_at' => $data->expiresAt,
            'created_at' => time(),
            'attempts' => 0,
        ];

        // 存储到后端
        $this->storage->store($key, $storeData, $config['expires_in']);

        // 返回渲染数据
        $renderData = $driverInstance->render($data);
        $renderData['key'] = $key;
        $renderData['type'] = $activeDriver;
        $renderData['expires_in'] = $config['expires_in'];

        return $renderData;
    }

    /**
     * 校验验证码
     *
     * @return bool 是否通过
     */
    public function verify(string $key, mixed $answer): bool
    {
        $stored = $this->storage->get($key);
        if ($stored === null) {
            Log::warning('验证码不存在或已失效', ['key' => substr($key, 0, 32)]);
            return false;
        }

        // 检查过期
        if (time() > ($stored['expires_at'] ?? 0)) {
            Log::info('验证码已过期', ['key' => substr($key, 0, 32), 'expires_at' => $stored['expires_at']]);
            $this->storage->delete($key);
            return false;
        }

        // 检查尝试次数
        $config = $this->getConfig();
        $maxAttempts = (int) ($config['max_attempts'] ?? 5);
        $currentAttempts = $this->storage->incrementAttempts($key);
        if ($currentAttempts > $maxAttempts) {
            Log::info('验证码尝试次数超限', ['key' => substr($key, 0, 32), 'attempts' => $currentAttempts]);
            $this->storage->delete($key);
            return false;
        }

        // 获取驱动进行校验
        try {
            $driver = $this->resolveDriver($stored['type']);

            // 大小写归一：图片字符验证码在「不区分大小写」时，生成阶段已把答案存为小写，
            // 用户输入需同步转为小写再比较，否则小写输入会被判为失败。
            // 归一逻辑集中在此处，避免各驱动重复实现且易漏读配置。
            $normalizedAnswer = $answer;
            $normalizedStored = $stored['answer'];
            if ($this->shouldNormalizeCase($stored['type'], $config) && is_string($answer)) {
                $normalizedAnswer = mb_strtolower(trim($answer));
                $normalizedStored = mb_strtolower((string) $stored['answer']);
            }

            $result = $driver->verify($normalizedAnswer, $normalizedStored);

            Log::info('验证码校验结果', [
                'type' => $stored['type'],
                'result' => $result ? 'pass' : 'fail',
                'input' => is_string($answer) ? $answer : json_encode($answer),
                'expected' => is_string($stored['answer']) ? $stored['answer'] : json_encode($stored['answer']),
                // 归一化后实际参与比较的值，便于排查大小写相关失败
                'compared_input' => is_string($normalizedAnswer) ? $normalizedAnswer : json_encode($normalizedAnswer),
                'compared_expected' => is_string($normalizedStored) ? $normalizedStored : json_encode($normalizedStored),
                'case_sensitive' => (bool) ($config['case_sensitive'] ?? false),
            ]);

            if ($result) {
                $this->storage->delete($key);
            }

            return $result;
        } catch (\Throwable $e) {
            Log::error('验证码校验异常', ['key' => $key, 'error' => $e->getMessage()]);
            return false;
        }
    }

    /**
     * 获取当前配置
     */
    public function getConfig(): array
    {
        $prefix = 'app_cmspro_captcha_';

        return [
            'driver' => ConfigItem::where('code', $prefix . 'driver')->value('value') ?? 'image',
            'storage' => ConfigItem::where('code', $prefix . 'storage')->value('value') ?? 'session',
            'length' => (int) (ConfigItem::where('code', $prefix . 'length')->value('value') ?? 4),
            'math_difficulty' => ConfigItem::where('code', $prefix . 'math_difficulty')->value('value') ?? 'easy',
            'expires_in' => (int) (ConfigItem::where('code', $prefix . 'expires_in')->value('value') ?? 300),
            'max_attempts' => (int) (ConfigItem::where('code', $prefix . 'max_attempts')->value('value') ?? 5),
            'noise_level' => ConfigItem::where('code', $prefix . 'noise_level')->value('value') ?? 'medium',
            'font_size' => (int) (ConfigItem::where('code', $prefix . 'font_size')->value('value') ?? 20),
            'case_sensitive' => ConfigItem::where('code', $prefix . 'case_sensitive')->value('value') === '1',
            'image_width' => (int) (ConfigItem::where('code', $prefix . 'image_width')->value('value') ?? 120),
            'image_height' => (int) (ConfigItem::where('code', $prefix . 'image_height')->value('value') ?? 40),
            'slider_image_dir' => ConfigItem::where('code', $prefix . 'slider_image_dir')->value('value') ?: public_path('apps/cmspro.captcha/slider'),
            'rotate_image_dir' => ConfigItem::where('code', $prefix . 'rotate_image_dir')->value('value') ?: public_path('apps/cmspro.captcha/rotate'),
        ];
    }

    /**
     * 判断当前校验是否应做大小写归一。
     *
     * 仅图片字符验证码存在大小写概念，其余模式（算术/中文/点选/滑块/旋转/按钮）
     * 不受「大小写敏感」配置影响，无需归一。
     */
    private function shouldNormalizeCase(string $type, array $config): bool
    {
        return $type === 'image' && !(bool) ($config['case_sensitive'] ?? false);
    }

    private function resolveDriver(string $driverType): CaptchaDriverInterface
    {
        $class = self::DRIVER_MAP[$driverType] ?? null;
        if (!$class || !class_exists($class)) {
            throw new \InvalidArgumentException("不支持的验证码驱动: {$driverType}");
        }

        return new $class();
    }

    private function resolveStorage(): StorageInterface
    {
        $storageType = ConfigItem::where('code', 'app_cmspro_captcha_storage')->value('value') ?? 'session';

        return match ($storageType) {
            'cache' => new \App\Apps\CmsproCaptcha\Storages\CacheStorage(),
            default => new \App\Apps\CmsproCaptcha\Storages\SessionStorage(),
        };
    }
}
