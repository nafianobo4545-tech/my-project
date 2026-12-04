<?php
declare(strict_types=1);
// Development only. Apache serves public/index.php directly on mi-linux.
$path=rawurldecode(parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH) ?: '/');
$file=realpath(__DIR__.$path);
if ($file && str_starts_with($file,__DIR__.DIRECTORY_SEPARATOR) && is_file($file)
    && !str_contains($path,'..') && !preg_match('~(^|/)\.~',$path)
    && in_array(strtolower(pathinfo($file,PATHINFO_EXTENSION)),['css','js','svg','ttf','woff2','json','png','jpg','ico'],true)) return false;
if (!in_array($path,['/','/index.php'],true)) {
    http_response_code(404); exit('Not found');
}
require __DIR__.'/index.php';
