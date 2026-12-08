<?php

// Router untuk server bawaan PHP (php -S)
// Supaya URL berekstensi seperti .jpg tetap diteruskan ke Lumen
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));

// kalau yang diminta file asli di folder public (misal favicon), tampilkan apa adanya
if ($uri !== '/' && is_file(__DIR__ . '/public' . $uri)) {
    return false;
}

// selain itu, serahkan ke Lumen
require_once __DIR__ . '/public/index.php';