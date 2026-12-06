<?php

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

$siteUrl = rtrim($argv[1] ?? '', '/');
if (! filter_var($siteUrl, FILTER_VALIDATE_URL)) {
    throw new InvalidArgumentException('Pass the GitHub Pages site URL.');
}

config([
    'app.static_export' => true,
    'app.url' => $siteUrl,
    'session.driver' => 'array',
]);

$prefix = parse_url($siteUrl, PHP_URL_PATH) ?? '';
$origin = substr($siteUrl, 0, strlen($siteUrl) - strlen($prefix));
$output = dirname(__DIR__).'/dist';
$files = $app->make('files');
$files->ensureDirectoryExists($output.'/report');

foreach (['/' => 'index.html', '/report' => 'report/index.html'] as $route => $file) {
    $request = Request::create($origin.$route);
    $response = $kernel->handle($request);

    if (! $response->isSuccessful()) {
        throw new RuntimeException("Export failed for {$route}: HTTP ".$response->getStatusCode());
    }

    $html = str_replace($origin.'/build/', '/build/', $response->getContent());
    $html = str_replace($origin.'/media/', $siteUrl.'/media/', $html);
    $html = preg_replace('~(?<=[", ])/(?=#|media/|build/|favicon\.svg)~', $prefix.'/', $html);
    $html = str_replace('href="/report"', 'href="'.$prefix.'/report/"', $html);
    $files->put($output.'/'.$file, $html);
}

$files->copyDirectory(public_path('media'), $output.'/media');
$files->copyDirectory(public_path('build/assets'), $output.'/build/assets');
$files->copy(public_path('favicon.svg'), $output.'/favicon.svg');
$files->put($output.'/.nojekyll', '');
