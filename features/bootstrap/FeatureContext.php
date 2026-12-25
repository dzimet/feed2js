<?php

declare(strict_types=1);

use Behat\Behat\Context\Context;
use Behat\Hook\AfterSuite;
use Behat\Hook\BeforeSuite;
use Behat\Step\DataTable;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;

/**
 * End-to-end steps: two php -S servers (fixtures + feed2js app), the widget
 * is exercised over HTTP exactly as a browser would.
 */
final class FeatureContext implements Context
{
    /** @var array<int, resource> */
    private static array $procs = [];

    private static int $feedPort = 0;

    private static int $appPort = 0;

    private string $feedUrl = '';

    /** @var array<string, string> */
    private array $params = [];

    /** @var array{body: string, status: int, type: string}|null */
    private ?array $response = null;

    #[BeforeSuite]
    public static function startServers(): void
    {
        $root = dirname(__DIR__, 2);

        self::$feedPort = self::startServer(
            $root . '/tests/fixtures',
            $root . '/tests/fixtures/http/router.php'
        );
        self::$appPort = self::startServer($root);
    }

    #[AfterSuite]
    public static function stopServers(): void
    {
        foreach (self::$procs as $proc) {
            proc_terminate($proc);
            proc_close($proc);
        }

        self::$procs = [];
    }

    private static function startServer(string $docRoot, ?string $router = null): int
    {
        $port = self::findPort();
        $cmd = [PHP_BINARY, '-S', '127.0.0.1:' . $port, '-t', $docRoot];

        if ($router !== null) {
            $cmd[] = $router;
        }

        $proc = proc_open(
            $cmd,
            [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']],
            $pipes,
            $docRoot
        );

        if (!is_resource($proc)) {
            throw new RuntimeException('Failed to start php -S in ' . $docRoot);
        }

        self::$procs[] = $proc;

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

        $name = (string) stream_socket_get_name($sock, false);
        fclose($sock);

        return (int) substr($name, strrpos($name, ':') + 1);
    }

    private function reset(): void
    {
        $this->feedUrl = '';
        $this->params = [];
        $this->response = null;
    }

    #[Given('/^a feed named "([^"]+)"$/')]
    public function aFeedNamed(string $name): void
    {
        $this->reset();
        $this->feedUrl = 'http://127.0.0.1:' . self::$feedPort . '/' . $name
            . '?cb=' . uniqid('gh', true);
    }

    #[Given('/^the raw feed url "([^"]+)"$/')]
    public function theRawFeedUrl(string $url): void
    {
        $this->reset();
        $this->feedUrl = $url;
    }

    #[Given('/^the feed endpoint "([^"]+)"$/')]
    public function theFeedEndpoint(string $path): void
    {
        $this->reset();
        $this->feedUrl = 'http://127.0.0.1:' . self::$feedPort . $path;
    }

    #[Given('/^an inline feed:$/')]
    public function anInlineFeed(string $xml): void
    {
        $this->reset();
        $b64 = strtr(base64_encode($xml), '+/', '-_');
        $this->feedUrl = 'http://127.0.0.1:' . self::$feedPort . '/gen?x=' . $b64
            . '&cb=' . uniqid('gh', true);
    }

    #[When('/^I request the widget$/')]
    public function iRequestTheWidget(): void
    {
        $this->fetchWidget($this->buildQuery());
    }

    #[When('/^I request the widget with:$/')]
    public function iRequestTheWidgetWith(DataTable $table): void
    {
        foreach ($table->asLists() as $row) {
            $this->params[$row[0]] = $row[1] ?? '';
        }

        $this->fetchWidget($this->buildQuery());
    }

    #[When('/^I request the widget with the raw query "([^"]*)"$/')]
    public function iRequestTheWidgetWithRawQuery(string $rawQuery): void
    {
        $this->fetchWidget('?' . str_replace('FEEDPORT', (string) self::$feedPort, $rawQuery));
    }

    #[When('/^I GET the app path "([^"]+)"$/')]
    public function iGetTheAppPath(string $path): void
    {
        $this->reset();
        $this->response = $this->fetch(
            'http://127.0.0.1:' . self::$appPort . '/' . ltrim($path, '/')
        );
    }

    private function buildQuery(): string
    {
        $parts = [];

        if ($this->feedUrl !== '') {
            $parts[] = 'src=' . rawurlencode($this->feedUrl);
        }

        foreach ($this->params as $key => $value) {
            $parts[] = rawurlencode($key) . '=' . rawurlencode($value);
        }

        return '?' . implode('&', $parts);
    }

    private function fetchWidget(string $query): void
    {
        $this->response = $this->fetch(
            'http://127.0.0.1:' . self::$appPort . '/feed2js.php' . $query
        );
    }

    /** @return array{body: string, status: int, type: string} */
    private function fetch(string $url): array
    {
        $context = stream_context_create(['http' => [
            'timeout' => 40,
            'ignore_errors' => true,
        ]]);

        $body = @file_get_contents($url, false, $context);

        $status = 0;
        $type = '';
        foreach ($http_response_header ?? [] as $line) {
            if (preg_match('#^HTTP/\S+\s+(\d{3})#', $line, $m) === 1) {
                $status = (int) $m[1];
            } elseif (stripos($line, 'content-type:') === 0) {
                $type = strtolower(trim(substr($line, 13)));
            }
        }

        return ['body' => (string) $body, 'status' => $status, 'type' => $type];
    }

    #[Then('/^the response is JavaScript with status (\d+)$/')]
    #[Then('/^the response is JavaScript$/')]
    public function theResponseIsJavaScript(int $status = 200): void
    {
        $this->requireResponse();

        if ($this->response['status'] !== $status) {
            throw new RuntimeException("expected HTTP $status, got {$this->response['status']}");
        }

        if (!str_contains($this->response['type'], 'javascript')) {
            throw new RuntimeException("expected JavaScript content type, got '{$this->response['type']}'");
        }
    }

    #[Then('/^the response is HTML with status (\d+)$/')]
    #[Then('/^the response is HTML$/')]
    public function theResponseIsHtml(int $status = 200): void
    {
        $this->requireResponse();

        if ($this->response['status'] !== $status) {
            throw new RuntimeException("expected HTTP $status, got {$this->response['status']}");
        }

        if (!str_contains($this->response['type'], 'html')) {
            throw new RuntimeException("expected HTML content type, got '{$this->response['type']}'");
        }
    }

    #[Then('/^the response is free of PHP diagnostics$/')]
    public function theResponseIsFreeOfPhpDiagnostics(): void
    {
        foreach (['Warning:', 'Deprecated:', 'Fatal error:', 'Notice:'] as $needle) {
            $this->expectNotInBody($needle, 'PHP diagnostic');
        }
    }

    #[Then('/^the connection is confirmed$/')]
    public function theConnectionIsConfirmed(): void
    {
        $this->expectInBody('feed2js_ck = true;', 'connection confirmation');
    }

    #[Then('/^the connection is not confirmed and an error is reported$/')]
    public function theConnectionIsNotConfirmedWithError(): void
    {
        $this->expectNotInBody('feed2js_ck', 'connection confirmation');
        $this->expectInBody('Feed failed', 'graceful error message');
    }

    #[Then('/^the response contains "([^"]*)"$/')]
    public function theResponseContains(string $needle): void
    {
        $this->expectInBody($needle, 'needle');
    }

    #[Then('/^the response does not contain "([^"]*)"$/')]
    public function theResponseDoesNotContain(string $needle): void
    {
        $this->expectNotInBody($needle, 'forbidden needle');
    }

    #[Then('/^the response contains exactly:$/')]
    public function theResponseContainsExactly(DataTable $table): void
    {
        foreach ($table->asLists() as $row) {
            $this->expectInBody($row[0], 'needle');
        }
    }

    #[Then('/^no href uses the "([^"]+)" scheme$/')]
    public function noHrefUsesTheScheme(string $scheme): void
    {
        if (preg_match('#href="' . preg_quote($scheme, '#') . ':#i', $this->body()) === 1) {
            throw new RuntimeException("href with '$scheme:' scheme found in output");
        }
    }

    #[Then('/^the output is free of raw closing script tags$/')]
    public function theOutputIsFreeOfRawClosingScriptTags(): void
    {
        $this->expectNotInBody('</script', 'raw closing script tag');
    }

    #[Then('/^at least (\d+) items are rendered$/')]
    public function atLeastItemsAreRendered(int $count): void
    {
        $rendered = substr_count($this->body(), "</li>");

        if ($rendered < $count) {
            throw new RuntimeException("expected at least $count items, got $rendered");
        }
    }

    #[Then('/^at most (\d+) items are rendered$/')]
    public function atMostItemsAreRendered(int $count): void
    {
        $rendered = substr_count($this->body(), "</li>");

        if ($rendered > $count) {
            throw new RuntimeException("expected at most $count items, got $rendered");
        }
    }

    #[Then('/^the connection is confirmed or a graceful error is reported$/')]
    public function theConnectionIsConfirmedOrError(): void
    {
        $body = $this->body();
        $confirmed = str_contains($body, 'feed2js_ck = true;');
        $error = str_contains($body, 'Feed failed');

        if ($confirmed === $error) {
            throw new RuntimeException('expected exactly one of confirmed/error outcome');
        }
    }

    private function requireResponse(): void
    {
        if ($this->response === null) {
            throw new RuntimeException('no request made');
        }
    }

    private function body(): string
    {
        $this->requireResponse();

        return $this->response['body'];
    }

    private function expectInBody(string $needle, string $what): void
    {
        if (!str_contains($this->body(), $needle)) {
            throw new RuntimeException(
                "missing $what '$needle' in response:\n" . substr($this->body(), 0, 400)
            );
        }
    }

    private function expectNotInBody(string $needle, string $what): void
    {
        if (str_contains($this->body(), $needle)) {
            throw new RuntimeException(
                "unexpected $what '$needle' found in response:\n" . substr($this->body(), 0, 400)
            );
        }
    }
}
