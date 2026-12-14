<?php

// Router cho máy chủ PHP tích hợp (php -S): trả thẳng file tĩnh có thật trong public/
// (ảnh /storage/..., favicon), mọi đường dẫn khác chuyển cho Laravel.
// Dùng: php -S 127.0.0.1:8000 -t public server.php

$publicPath = __DIR__.'/public';

$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '');

if ($uri !== '/' && is_file($publicPath.$uri)) {
    return false;
}

require_once $publicPath.'/index.php';
