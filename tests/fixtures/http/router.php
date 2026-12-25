<?php

declare(strict_types=1);

/*
 * Router for the fixture feed server (php -S).
 * Serves fixture XML plus a set of hostile/degenerate endpoints used
 * by the Gherkin and PHPUnit integration suites.
 */

$fixtures = dirname(__DIR__) . '/';
$path = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);

$serve = static function (string $file, string $type = 'application/xml'): void {
    header('Content-Type: ' . $type);
    readfile($file);
};

match (true) {
    $path === '/status/404' => (static function (): void {
        http_response_code(404);
        echo 'gone';
    })(),
    $path === '/status/500' => (static function (): void {
        http_response_code(500);
        echo 'boom';
    })(),
    $path === '/status/403' => (static function (): void {
        http_response_code(403);
        echo 'nope';
    })(),
    $path === '/empty.xml' => (static function (): void {
    })(),
    $path === '/slow.xml' => (static function () use ($serve, $fixtures): void {
        sleep(2);
        $serve($fixtures . 'rss2.xml');
    })(),
    $path === '/redirect.xml' => (static function (): void {
        header('Location: /rss2.xml', true, 302);
    })(),
    $path === '/redirect-loop.xml' => (static function (): void {
        header('Location: /redirect-loop.xml', true, 302);
    })(),
    $path === '/binary.xml' => (static function (): void {
        header('Content-Type: application/octet-stream');
        echo random_bytes(4096);
    })(),
    $path === '/latin1.xml' => (static function () use ($serve, $fixtures): void {
        $serve($fixtures . 'latin1.xml', 'application/xml; charset=iso-8859-1');
    })(),
    $path === '/utf16.xml' => (static function () use ($serve, $fixtures): void {
        $serve($fixtures . 'utf16.xml', 'application/xml; charset=utf-16');
    })(),
    $path === '/gen' => (static function (): void {
        header('Content-Type: application/xml');
        $b64 = strtr((string) ($_GET['x'] ?? ''), '-_', '+/');
        echo base64_decode($b64, true) === false ? 'INVALID' : base64_decode($b64);
    })(),
    is_file($fixtures . ltrim((string) $path, '/')) => $serve($fixtures . ltrim((string) $path, '/')),
    default => (static function (): void {
        http_response_code(404);
        echo 'not found';
    })(),
};

return true;
