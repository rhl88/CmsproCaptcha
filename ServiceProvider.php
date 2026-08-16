<?php

namespace App\Apps\CmsproCaptcha;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider as BaseServiceProvider;

class ServiceProvider extends BaseServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            base_path('app/Apps/CmsproCaptcha/Config/captcha.php'),
            'apps.cmspro.captcha'
        );
    }

    public function boot(): void
    {
        $this->registerRoutes();
        $this->loadViews();
    }

    protected function registerRoutes(): void
    {
        // 后台管理路由
        Route::prefix('admin/cmspro/captcha')
            ->namespace('App\Apps\CmsproCaptcha\Controllers\Admin')
            ->middleware(['web', 'auth:admin'])
            ->group(base_path('app/Apps/CmsproCaptcha/Routes/admin.php'));

        // 公开 API 路由（无需认证，供前后台调用）
        Route::prefix('api/captcha')
            ->namespace('App\Apps\CmsproCaptcha\Controllers')
            ->middleware(['web'])
            ->group(base_path('app/Apps/CmsproCaptcha/Routes/api.php'));
    }

    protected function loadViews(): void
    {
        $this->loadViewsFrom(
            base_path('app/Apps/CmsproCaptcha/Views'),
            'cmsprocaptcha'
        );
    }
}
