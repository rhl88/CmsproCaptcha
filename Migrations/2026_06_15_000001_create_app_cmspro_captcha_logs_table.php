<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_captcha_logs')) {
            return;
        }

        Schema::create('app_cmspro_captcha_logs', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('key', 64)->comment('验证码唯一标识');
            $table->string('type', 20)->comment('验证码类型');
            $table->string('ip', 45)->default('')->comment('请求IP地址');
            $table->unsignedTinyInteger('result')->default(0)->comment('结果：0-失败 1-成功');
            $table->unsignedInteger('attempt_count')->default(1)->comment('尝试次数');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('key', 'idx_key');
            $table->index('ip', 'idx_ip');
            $table->index('create_time', 'idx_create_time');
        });

        DB::statement("ALTER TABLE `app_cmspro_captcha_logs` COMMENT '验证码应用-验证日志表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_captcha_logs');
    }
};
