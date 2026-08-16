<?php

namespace App\Apps\CmsproCaptcha\Controllers;

use App\Apps\CmsproCaptcha\CaptchaService;
use App\Apps\CmsproCaptcha\Models\CaptchaLog;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class CaptchaController extends Controller
{
    public function __construct(
        private readonly CaptchaService $service,
    ) {}

    /**
     * 生成验证码
     */
    public function generate(Request $request): \Illuminate\Http\JsonResponse
    {
        // 频率限制：同一 IP 每分钟最多 10 次
        $executed = RateLimiter::attempt(
            'captcha-generate:' . $request->ip(),
            $perMinute = 10,
            function () use ($request) {
                return true;
            },
        );

        if (!$executed) {
            return response()->json(
                ApiResponse::error(40002, '操作过于频繁，请稍后再试')
            , 429);
        }

        try {
            $driver = $request->input('driver');
            $data = $this->service->generate($driver ?: null);

            return response()->json(ApiResponse::success($data, 'ok'));
        } catch (\Throwable $e) {
            return response()->json(
                ApiResponse::error(40000, '验证码生成失败：' . $e->getMessage())
            , 500);
        }
    }

    /**
     * 校验验证码
     */
    public function verify(Request $request): \Illuminate\Http\JsonResponse
    {
        $key = $request->input('key', '');
        $answer = $request->input('answer');

        if (empty($key)) {
            return response()->json(ApiResponse::error(40001, '缺少验证码标识'));
        }

        $startTime = microtime(true);
        $result = $this->service->verify($key, $answer);

        // 记录日志
        try {
            CaptchaLog::create([
                'key' => substr($key, 0, 64),
                'type' => $request->input('type', ''),
                'ip' => $request->ip(),
                'result' => $result ? 1 : 0,
                'attempt_count' => 1,
            ]);
        } catch (\Throwable $e) {
            // 日志记录失败不影响主流程
        }

        if ($result) {
            return response()->json(ApiResponse::success(null, '验证通过'));
        }

        return response()->json(ApiResponse::error(40001, '验证码错误或已过期'));
    }
}
