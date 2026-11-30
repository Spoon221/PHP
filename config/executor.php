<?php

return [
    'driver' => env('EXECUTOR_DRIVER', 'local'),

    'php_binary' => env('EXECUTOR_PHP_BINARY', PHP_BINARY),

    'image' => env('EXECUTOR_DOCKER_IMAGE', 'php:'.PHP_MAJOR_VERSION.'.'.PHP_MINOR_VERSION.'-cli'),

    'timeout' => (int) env('EXECUTOR_TIMEOUT', 5),

    'memory' => env('EXECUTOR_MEMORY', '128M'),

    'cpu' => env('EXECUTOR_CPU', '0.5'),

    'max_output' => (int) env('EXECUTOR_MAX_OUTPUT', 65536),

    'max_code_length' => (int) env('EXECUTOR_MAX_CODE_LENGTH', 10000),
];
