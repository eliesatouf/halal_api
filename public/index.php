<?php

use App\Kernel;

require_once dirname(__DIR__).'/vendor/autoload_runtime.php';

return function (array $context) {
    $requestUri = $_SERVER['REQUEST_URI'] ?? '';
    $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
    $pathInfo = $_SERVER['PATH_INFO'] ?? '';

    if ($scriptName && $pathInfo && !str_starts_with($requestUri, $scriptName)) {
        $_SERVER['REQUEST_URI'] = $scriptName . $pathInfo;
    }

    return new Kernel($context['APP_ENV'], (bool) $context['APP_DEBUG']);
};
