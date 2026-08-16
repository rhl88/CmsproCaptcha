<?php

namespace App\Apps\CmsproCaptcha\Contracts;

use App\Apps\CmsproCaptcha\CaptchaData;

interface CaptchaDriverInterface
{
    /**
     * 生成验证码数据
     *
     * @param array $config 验证码配置参数
     * @return CaptchaData 验证码数据对象
     */
    public function generate(array $config): CaptchaData;

    /**
     * 校验用户提交的答案
     *
     * @param mixed $answer 用户提交的答案
     * @param mixed $storedData 存储的正确数据
     * @return bool 是否通过
     */
    public function verify(mixed $answer, mixed $storedData): bool;

    /**
     * 返回前端渲染所需的数据
     *
     * @param CaptchaData $data 验证码数据
     * @return array 渲染数据（如 base64 图片、坐标信息等）
     */
    public function render(CaptchaData $data): array;
}
