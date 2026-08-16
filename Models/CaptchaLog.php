<?php

namespace App\Apps\CmsproCaptcha\Models;

use App\Models\BaseModel;

class CaptchaLog extends BaseModel
{
    protected $table = 'app_cmspro_captcha_logs';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'key',
        'type',
        'ip',
        'result',
        'attempt_count',
    ];
}
