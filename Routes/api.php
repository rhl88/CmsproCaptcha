<?php

use App\Apps\CmsproCaptcha\Controllers\CaptchaController;
use Illuminate\Support\Facades\Route;

// 公开 API（无需认证，用于前台和后台调用）
Route::post('generate', [CaptchaController::class, 'generate']);
Route::post('verify', [CaptchaController::class, 'verify']);
