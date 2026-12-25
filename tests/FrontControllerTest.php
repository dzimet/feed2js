<?php

declare(strict_types=1);

namespace Feed2Js\Tests;

use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * End-to-end test: run feed2js.php under php -S and fetch feeds from a
 * second php -S instance serving the fixture directory.
 */
final class FrontControllerTest extends TestCase
{
    /** @var array<int, resource> */
    private static array $servers = [];

    private static int $appPort = 0;

    private static int $feedPort = 0;

    public static function setUpBeforeClass(): void
    {
        self::$feedPort = self::startServer(__DIR__ . '/fixtures');
        self::$appPort = self::startServer(dirname(__DIR__));
    }

    public static function tearDownAfterClass(): void
    {
        foreach (self::$servers as $proc) {
            if (is_resource($proc)) {
                proc_terminate($proc);
                proc_close($proc);
            }
        }
        self::$servers = [];
    }

    private static function startServer(string $docRoot): int
    {
        $port = self::findPort();
        $proc = proc_open(
            [PHP_BINARY, '-S', '127.0.0.1:' . $port, '-t', $docRoot],
            [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']],
            $pipes,
            $docRoot
        );

        if (!is_resource($proc)) {
            throw new RuntimeException('Failed to start php -S in ' . $docRoot);
        }

        self::$servers[] = $proc;

        $deadline = microtime(true) + 10.0;
        while (microtime(true) < $deadline) {
            $sock = @fsockopen('127.0.0.1', $port, $errno, $errstr, 0.2);
            if ($sock !== false) {
                fclose($sock);
                return $port;
            }
            usleep(100000);
        }

        throw new RuntimeException('php -S on port ' . $port . ' never came up');
    }

    private static function findPort(): int
    {
        $sock = stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
        if ($sock === false) {
            throw new RuntimeException('Cannot allocate port: ' . $errstr);
        }

        $name = stream_socket_get_name($sock, false);
        fclose($sock);

        return (int) substr((string) $name, strrpos((string) $name, ':') + 1);
    }

    /**
     * @return array{0: string, 1: int, 2: string} body, status code, content type
     */
    private function fetch(string $path): array
    {
        $context = stream_context_create(['http' => [
            'timeout' => 15,
            'ignore_errors' => true,
        ]]);

        $body = @file_get_contents(
            'http://127.0.0.1:' . self::$appPort . $path,
            false,
            $context
        );

        $status = 0;
        $type = '';
        foreach ($http_response_header ?? [] as $line) {
            if (preg_match('#^HTTP/\S+\s+(\d{3})#', $line, $m)) {
                $status = (int) $m[1];
            } elseif (stripos($line, 'content-type:') === 0) {
                $type = strtolower(trim(substr($line, 13)));
            }
        }

        return [(string) $body, $status, $type];
    }

    private function feedUrl(string $fixture): string
    {
        return 'http://127.0.0.1:' . self::$feedPort . '/' . $fixture
            . '?cb=' . uniqid('f2j', true);
    }

    public function testHappyPath(): void
    {
        [$body, $status, $type] = $this->fetch(
            '/feed2js.php?src=' . urlencode($this->feedUrl('rss2.xml'))
        );

        $this->assertSame(200, $status);
        $this->assertStringContainsString('javascript', $type);
        $this->assertStringContainsString('feed2js_ck = true;', $body);
        $this->assertStringContainsString('Second item', $body);
        $this->assertStringContainsString("it\\'s here", $body);
    }

    public function testQueryParamOnFeedUrlIsPreserved(): void
    {
        [$body, $status] = $this->fetch(
            '/feed2js.php?src=' . urlencode($this->feedUrl('rss2.xml')) . '&num=2'
        );

        $this->assertSame(200, $status);
        $this->assertStringContainsString('feed2js_ck = true;', $body);
        $this->assertStringNotContainsString('Titleless', $body);
    }

    public function testAtomFeedEndToEnd(): void
    {
        [$body] = $this->fetch(
            '/feed2js.php?src=' . urlencode($this->feedUrl('atom10.xml')) . '&au=y&date=y&chan=y'
        );

        $this->assertStringContainsString('Atom entry one', $body);
        $this->assertStringContainsString('(Bob Atom)', $body);
        $this->assertStringContainsString('An atom feed', $body);
    }

    public function testBrokenFeedYieldsGracefulError(): void
    {
        [$body, $status, $type] = $this->fetch(
            '/feed2js.php?src=' . urlencode($this->feedUrl('broken.xml'))
        );

        $this->assertSame(200, $status);
        $this->assertStringContainsString('javascript', $type);
        $this->assertStringNotContainsString('feed2js_ck', $body);
        $this->assertStringContainsString('Feed failed', $body);
    }

    public function testHtmlPageYieldsGracefulError(): void
    {
        [$body] = $this->fetch(
            '/feed2js.php?src=' . urlencode($this->feedUrl('html.xml'))
        );

        $this->assertStringNotContainsString('feed2js_ck', $body);
        $this->assertStringContainsString('Feed failed', $body);
    }

    public function testMissingSrcFallsBackToNosource(): void
    {
        [$body] = $this->fetch('/feed2js.php');

        $this->assertStringContainsString('Feed failed', $body);
        $this->assertStringContainsString('nosource.php', $body);
    }

    public function testInjectionAttemptIsRejected(): void
    {
        $malicious = 'http://127.0.0.1:' . self::$feedPort . '/rss2.xml" onload="evil(';
        [$body] = $this->fetch('/feed2js.php?src=' . urlencode($malicious));

        $this->assertStringNotContainsString('feed2js_ck', $body);
        $this->assertStringNotContainsString('onload="evil', $body);
        $this->assertStringContainsString('Feed failed', $body);
    }
}
