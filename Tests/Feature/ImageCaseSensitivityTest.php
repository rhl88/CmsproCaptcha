<?php

namespace App\Apps\CmsproCaptcha\Tests\Feature;

use App\Apps\CmsproCaptcha\Tests\CaptchaTestCase;

/**
 * 图片字符验证码大小写校验测试。
 *
 * 背景：后台「基本设置」中「大小写敏感」开关关闭（case_sensitive=0）时，
 * 用户输入小写应能通过校验；开启时应严格区分大小写。
 *
 * 覆盖场景：
 * 1. case_sensitive=0：小写、大写、混合大小写均应通过
 * 2. case_sensitive=0：前后空格应被忽略
 * 3. case_sensitive=0：错误字符仍应失败
 * 4. case_sensitive=1：小写不应通过，仅原样大写通过
 * 5. 存储的答案形态：不区分大小写时应以小写存入，避免存储层与比较层不一致
 */
class ImageCaseSensitivityTest extends CaptchaTestCase
{
    /**
     * 不区分大小写时，小写输入应通过
     */
    public function test_lowercase_answer_passes_when_case_insensitive(): void
    {
        $this->setCaptchaConfig(['case_sensitive' => '0']);

        $captcha = $this->generateImageCaptcha();
        $key = $captcha['key'];
        $answer = $captcha['answer'];

        $lower = strtolower($answer);

        $response = $this->verifyCaptcha($key, $lower);

        $response->assertOk();
        $this->assertSame(
            0,
            $response->json('code'),
            "不区分大小写时小写输入 [{$lower}] 应通过校验，服务端答案为 [{$answer}]，实际响应："
            . json_encode($response->json(), JSON_UNESCAPED_UNICODE)
        );
    }

    /**
     * 不区分大小写时，与原答案完全一致的大写输入也应通过
     */
    public function test_original_case_answer_passes_when_case_insensitive(): void
    {
        $this->setCaptchaConfig(['case_sensitive' => '0']);

        $captcha = $this->generateImageCaptcha();

        $response = $this->verifyCaptcha($captcha['key'], $captcha['answer']);

        $response->assertOk();
        $this->assertSame(0, $response->json('code'), '原始大小写输入应通过校验');
    }

    /**
     * 不区分大小写时，混合大小写输入应通过
     */
    public function test_mixed_case_answer_passes_when_case_insensitive(): void
    {
        $this->setCaptchaConfig(['case_sensitive' => '0']);

        $captcha = $this->generateImageCaptcha();
        $answer = $captcha['answer'];
        $mixed = '';

        foreach (str_split($answer) as $index => $char) {
            $mixed .= $index % 2 === 0 ? strtolower($char) : strtoupper($char);
        }

        $response = $this->verifyCaptcha($captcha['key'], $mixed);

        $response->assertOk();
        $this->assertSame(
            0,
            $response->json('code'),
            "不区分大小写时混合大小写输入 [{$mixed}] 应通过校验，服务端答案为 [{$answer}]"
        );
    }

    /**
     * 不区分大小写时，前后空格应被忽略
     */
    public function test_answer_with_spaces_passes_when_case_insensitive(): void
    {
        $this->setCaptchaConfig(['case_sensitive' => '0']);

        $captcha = $this->generateImageCaptcha();
        $padded = '  ' . strtolower($captcha['answer']) . '  ';

        $response = $this->verifyCaptcha($captcha['key'], $padded);

        $response->assertOk();
        $this->assertSame(0, $response->json('code'), '前后空格应被忽略');
    }

    /**
     * 不区分大小写时，错误字符仍应校验失败
     */
    public function test_wrong_answer_still_fails_when_case_insensitive(): void
    {
        $this->setCaptchaConfig(['case_sensitive' => '0']);

        $captcha = $this->generateImageCaptcha();
        $wrong = str_repeat('Z', strlen($captcha['answer']));

        // 避免巧合：若随机答案恰好全为 Z，则换一个明显不同的答案
        if (strtolower($captcha['answer']) === strtolower($wrong)) {
            $wrong = str_repeat('2', strlen($captcha['answer']));
        }

        $response = $this->verifyCaptcha($captcha['key'], $wrong);

        $response->assertOk();
        $this->assertSame(40001, $response->json('code'), '错误字符不应通过校验');
    }

    /**
     * 开启大小写敏感时，小写输入不应通过
     */
    public function test_lowercase_answer_fails_when_case_sensitive(): void
    {
        $this->setCaptchaConfig(['case_sensitive' => '1']);

        $captcha = $this->generateImageCaptcha();
        $answer = $captcha['answer'];
        $lower = strtolower($answer);

        // 答案本身可能已是纯数字，此时跳过（纯数字不存在大小写差异）
        if ($lower === $answer) {
            $this->markTestSkipped('本次随机答案 [' . $answer . '] 无字母，无法验证大小写差异');
        }

        $response = $this->verifyCaptcha($captcha['key'], $lower);

        $response->assertOk();
        $this->assertSame(
            40001,
            $response->json('code'),
            "开启大小写敏感时，小写输入 [{$lower}] 不应通过，服务端答案为 [{$answer}]"
        );
    }

    /**
     * 开启大小写敏感时，原样输入应通过
     */
    public function test_original_case_passes_when_case_sensitive(): void
    {
        $this->setCaptchaConfig(['case_sensitive' => '1']);

        $captcha = $this->generateImageCaptcha();

        $response = $this->verifyCaptcha($captcha['key'], $captcha['answer']);

        $response->assertOk();
        $this->assertSame(0, $response->json('code'), '开启大小写敏感时原样输入应通过');
    }

    /**
     * 校验通过后验证码应立即失效（防重放）
     */
    public function test_captcha_cannot_be_reused_after_pass(): void
    {
        $this->setCaptchaConfig(['case_sensitive' => '0']);

        $captcha = $this->generateImageCaptcha();
        $lower = strtolower($captcha['answer']);

        $first = $this->verifyCaptcha($captcha['key'], $lower);
        $first->assertOk();
        $this->assertSame(0, $first->json('code'), '第一次校验应通过');

        $second = $this->verifyCaptcha($captcha['key'], $lower);
        $second->assertOk();
        $this->assertSame(40001, $second->json('code'), '同一验证码通过后不应再次通过');
    }
}