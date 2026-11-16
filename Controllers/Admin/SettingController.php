<?php

namespace App\Apps\CmsproCaptcha\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\ConfigItem;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    /**
     * 显示设置页面
     */
    public function index()
    {
        return view('cmsprocaptcha::Admin.setting');
    }

    /**
     * 显示 Demo 体验页
     */
    public function demo()
    {
        return view('cmsprocaptcha::Admin.demo');
    }

    /**
     * 获取当前配置
     */
    public function getConfig(Request $request): \Illuminate\Http\JsonResponse
    {
        $prefix = 'app_cmspro_captcha_';
        $fields = [
            'driver', 'storage', 'length', 'math_difficulty',
            'expires_in', 'max_attempts', 'noise_level',
            'font_size', 'case_sensitive', 'image_width', 'image_height',
            'slider_image_dir', 'rotate_image_dir',
        ];

        $config = [];
        foreach ($fields as $field) {
            $item = ConfigItem::where('code', $prefix . $field)->first();
            $config[$field] = $item?->value ?? '';
        }

        return response()->json(ApiResponse::success($config));
    }

    /**
     * 更新配置
     */
    public function updateConfig(Request $request): \Illuminate\Http\JsonResponse
    {
        $validated = $request->validate([
            'driver' => 'required|in:image,math,chinese,click,slider,rotate,click_button',
            'storage' => 'required|in:session,cache',
            'length' => 'nullable|integer|min:2|max:6',
            'math_difficulty' => 'nullable|in:easy,hard',
            'expires_in' => 'nullable|integer|min:60|max:3600',
            'max_attempts' => 'nullable|integer|min:1|max:20',
            'noise_level' => 'nullable|in:low,medium,high',
            'font_size' => 'nullable|integer|min:10|max:40',
            'case_sensitive' => 'nullable|string',
            'image_width' => 'nullable|integer|min:80|max:400',
            'image_height' => 'nullable|integer|min:30|max:200',
            'slider_image_dir' => 'nullable|string|max:500',
            'rotate_image_dir' => 'nullable|string|max:500',
        ]);

        $prefix = 'app_cmspro_captcha_';

        // 开关型字段：Layui 的 checkbox 在未勾选时不会提交该字段，
        // 若统一按「空值跳过」处理，用户关闭开关后数据库仍保留原值 '1'，开关实际失效。
        // 因此对 case_sensitive 显式以「是否提交」判定布尔值，未提交即视为关闭并写入 '0'。
        $switches = ['case_sensitive'];
        $switchValues = [];
        foreach ($switches as $field) {
            $switchValues[$field] = $request->boolean($field) ? '1' : '0';
        }

        foreach ($validated as $key => $value) {
            // 开关型字段由上面的布尔判定接管，跳过原始的字符串值
            if (in_array($key, $switches, true)) {
                continue;
            }

            if ($value !== null && $value !== '') {
                ConfigItem::updateOrCreate(
                    ['code' => $prefix . $key],
                    ['value' => (string) $value]
                );
            }
        }

        foreach ($switchValues as $key => $value) {
            ConfigItem::updateOrCreate(
                ['code' => $prefix . $key],
                ['value' => $value]
            );
        }

        return response()->json(ApiResponse::success(null, '配置保存成功'));
    }

    /**
     * 生成预览验证码
     */
    public function preview(): \Illuminate\Http\JsonResponse
    {
        $service = new \App\Apps\CmsproCaptcha\CaptchaService();

        try {
            $data = $service->generate();
            return response()->json(ApiResponse::success($data));
        } catch (\Throwable $e) {
            return response()->json(
                ApiResponse::error(40000, '预览生成失败：' . $e->getMessage())
            , 500);
        }
    }
}
