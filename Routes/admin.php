<?php

use App\Apps\CmsproCaptcha\Controllers\Admin\SettingController;
use Illuminate\Support\Facades\Route;

// 设置页面
Route::get('/', [SettingController::class, 'index']);

// Demo 体验页
Route::get('/demo', [SettingController::class, 'demo']);

// 配置 API
Route::prefix('api')->group(function () {
    Route::get('config', [SettingController::class, 'getConfig']);
    Route::post('config', [SettingController::class, 'updateConfig']);
    Route::post('preview', [SettingController::class, 'preview']);
});
