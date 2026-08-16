<?php

return [
    'driver' => env('CAPTCHA_DRIVER', 'image'),
    'storage' => env('CAPTCHA_STORAGE', 'session'),
    'length' => 4,
    'math_difficulty' => 'easy',
    'expires_in' => 300,
    'max_attempts' => 5,
    'noise_level' => 'medium',
    'font_size' => 20,
    'case_sensitive' => false,
    'image_width' => 120,
    'image_height' => 40,
    'slider_image_dir' => '',
    'rotate_image_dir' => '',
];
