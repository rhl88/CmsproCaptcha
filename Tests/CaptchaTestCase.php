<?php

namespace App\Apps\CmsproCaptcha\Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

/**
 * 验证码应用测试基类。
 *
 * 统一承载：
 * 1. 清库前安全护栏——RefreshDatabase 会清空当前连接库的全部表，
 *    必须先确认连接为 sqlite :memory: 内存库（phpunit.xml 钉死），
 *    从代码层杜绝 phpunit --no-configuration 绕过配置清空真实业务库；
 * 2. 应用自带迁移——日志表不在框架 database/migrations 内，需补跑；
 * 3. 手动注册 ServiceProvider——内存库 apps 表为空，应用路由不会自动注册。
 */
abstract class CaptchaTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // 内存库中 apps 表为空，应用路由与视图不会被自动注册，
        // 这里手动注册应用的 ServiceProvider 以启用待测路由与视图
        $this->app->register(\App\Apps\CmsproCaptcha\ServiceProvider::class);

        config(['app.dev_mode' => false]);
    }

    /**
     * 清库前安全护栏：必须在 migrate:fresh 之前拦截。
     */
    protected function beforeRefreshingDatabase(): void
    {
        $connection = (string) config('database.default');
        $database = (string) config("database.connections.{$connection}.database");

        if ($connection !== 'sqlite' || $database !== ':memory:') {
            $this->fail(
                "检测到当前数据库连接为 [{$connection} => {$database}]，并非 sqlite :memory: 内存库。"
                . '为防止 RefreshDatabase 清空真实业务库，已中止测试。'
                . '请改用 `php artisan test` 运行（会加载 code/phpunit.xml 锁定内存库），'
                . '严禁使用 phpunit --no-configuration 绕过配置。'
            );
        }
    }

    /**
     * 说明：应用自带的验证日志表迁移未在此处执行。
     *
     * 原因：该迁移为 `create_time` 创建的索引名为 `idx_create_time`，而框架的
     * admin_notifications 表已使用同名索引。MySQL 的索引名仅在表内唯一，生产环境无冲突；
     * 但 SQLite（测试内存库）的索引名是**库级唯一**，两者叠加会抛
     * "index idx_create_time already exists"，导致全部测试无法启动。
     *
     * 业务影响：验证日志写入位于 CaptchaController::verify 的 try/catch 内，
     * 表不存在时会被静默忽略，不影响验证码校验主流程，故本测试集不依赖该表。
     */

    /**
     * 写入验证码配置项
     *
     * @param array<string, string> $overrides 覆盖默认配置
     */
    protected function setCaptchaConfig(array $overrides = []): void
    {
        $config = array_merge([
            'driver' => 'image',
            'storage' => 'session',
            'length' => '4',
            'math_difficulty' => 'easy',
            'expires_in' => '300',
            'max_attempts' => '5',
            'noise_level' => 'medium',
            'font_size' => '20',
            'case_sensitive' => '0',
            'image_width' => '120',
            'image_height' => '40',
            'slider_image_dir' => '',
            'rotate_image_dir' => '',
        ], $overrides);

        foreach ($config as $key => $value) {
            // config_items 的 group_id / name 为非空列，(group_id, code) 构成唯一键
            \App\Models\ConfigItem::updateOrCreate(
                ['group_id' => 0, 'code' => 'app_cmspro_captcha_' . $key],
                [
                    'name' => '验证码' . $key,
                    'value' => (string) $value,
                    'type' => 'text',
                    'sort' => 0,
                    'status' => 1,
                ]
            );
        }
    }

    /**
     * 以管理员身份登录，用于访问 /admin 下的后台接口
     */
    protected function actingAsAdmin(): \App\Models\AdminUser
    {
        $admin = \App\Models\AdminUser::create([
            'username' => 'captcha_admin_' . uniqid(),
            'password' => bcrypt('123456'),
            'name' => '验证码测试管理员',
            'status' => 1,
        ]);

        $this->actingAs($admin, 'admin');

        return $admin;
    }

    /**
     * 通过 HTTP 生成一个图片验证码，返回接口响应数据
     *
     * @return array{key: string, answer: string, image: string}
     */
    protected function generateImageCaptcha(): array
    {
        $response = $this->postJson('/api/captcha/generate', ['driver' => 'image']);
        $response->assertOk();

        $body = $response->json();
        $this->assertSame(0, $body['code'], '验证码生成接口应返回成功：' . json_encode($body, JSON_UNESCAPED_UNICODE));

        $key = $body['data']['key'];

        // 从真实存储（Session）读取服务端保存的正确答案，避免用渲染数据反推
        $stored = session('captcha_' . $key);
        $this->assertIsArray($stored, '生成后 Session 中应存在验证码存储数据');

        return [
            'key' => $key,
            'answer' => (string) $stored['answer'],
            'image' => (string) $body['data']['image'],
        ];
    }

    /**
     * 通过 HTTP 校验验证码，返回接口响应
     */
    protected function verifyCaptcha(string $key, mixed $answer): \Illuminate\Testing\TestResponse
    {
        return $this->postJson('/api/captcha/verify', [
            'key' => $key,
            'answer' => $answer,
        ]);
    }
}