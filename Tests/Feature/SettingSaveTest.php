<?php

namespace App\Apps\CmsproCaptcha\Tests\Feature;

use App\Models\ConfigItem;
use App\Apps\CmsproCaptcha\Tests\CaptchaTestCase;

/**
 * 后台配置保存测试。
 *
 * 背景：Layui 的 checkbox（lay-skin="switch"）在未勾选时**不会提交该字段**，
 * 而 updateConfig 原本统一按「空值跳过」处理，导致用户关闭「大小写敏感」后
 * 数据库仍保留旧值 '1'，开关实际失效。本测试锁定该回归。
 */
class SettingSaveTest extends CaptchaTestCase
{
    /**
     * 读取配置项当前值
     */
    protected function configValue(string $field): ?string
    {
        return ConfigItem::where('code', 'app_cmspro_captcha_' . $field)->value('value');
    }

    /**
     * 基础表单数据
     */
    protected function basePayload(array $overrides = []): array
    {
        return array_merge([
            'driver' => 'image',
            'storage' => 'session',
            'length' => '4',
            'expires_in' => '300',
            'max_attempts' => '5',
        ], $overrides);
    }

    /**
     * 开关勾选时保存为 1
     */
    public function test_switch_saved_as_one_when_checked(): void
    {
        $this->setCaptchaConfig(['case_sensitive' => '0']);
        $this->actingAsAdmin();

        $response = $this->postJson('/admin/cmspro/captcha/api/config', $this->basePayload([
            'case_sensitive' => '1',
        ]));

        $response->assertOk();
        $this->assertSame(0, $response->json('code'));
        $this->assertSame('1', $this->configValue('case_sensitive'), '勾选开关后应保存为 1');
    }

    /**
     * 开关不勾选（字段完全不提交）时应保存为 0，而不是保留旧值
     */
    public function test_switch_saved_as_zero_when_unchecked(): void
    {
        // 先置为开启，模拟用户此前打开过开关
        $this->setCaptchaConfig(['case_sensitive' => '1']);
        $this->actingAsAdmin();
        $this->assertSame('1', $this->configValue('case_sensitive'), '前置条件：开关初始为开启');

        // 用户关闭开关后提交，Layui 不会带上 case_sensitive 字段
        $response = $this->postJson('/admin/cmspro/captcha/api/config', $this->basePayload());

        $response->assertOk();
        $this->assertSame(0, $response->json('code'));
        $this->assertSame(
            '0',
            $this->configValue('case_sensitive'),
            '关闭开关（字段未提交）后应保存为 0，否则开关无法关闭'
        );
    }

    /**
     * 开关关闭后，图片验证码小写输入应能通过（端到端闭环验证）
     */
    public function test_lowercase_passes_after_switch_turned_off_via_setting(): void
    {
        $this->setCaptchaConfig(['case_sensitive' => '1']);
        $this->actingAsAdmin();

        // 通过后台接口关闭开关（不提交 case_sensitive 字段）
        $this->postJson('/admin/cmspro/captcha/api/config', $this->basePayload())->assertOk();
        $this->assertSame('0', $this->configValue('case_sensitive'));

        // 关闭后再生成并校验
        $captcha = $this->generateImageCaptcha();
        $lower = strtolower($captcha['answer']);

        $response = $this->verifyCaptcha($captcha['key'], $lower);

        $response->assertOk();
        $this->assertSame(
            0,
            $response->json('code'),
            "关闭大小写敏感后，小写输入 [{$lower}] 应通过，服务端答案为 [{$captcha['answer']}]"
        );
    }

    /**
     * 其他字段为空时不应覆盖已有值
     */
    public function test_empty_optional_field_does_not_override_existing_value(): void
    {
        $this->setCaptchaConfig(['font_size' => '28']);
        $this->actingAsAdmin();

        $response = $this->postJson('/admin/cmspro/captcha/api/config', $this->basePayload([
            'font_size' => '',
        ]));

        $response->assertOk();
        $this->assertSame('28', $this->configValue('font_size'), '空值不应覆盖已有配置');
    }
}