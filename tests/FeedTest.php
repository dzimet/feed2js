<?php

declare(strict_types=1);

namespace Feed2Js\Tests;

use Feed;
use FeedException;
use PHPUnit\Framework\TestCase;

final class FeedTest extends TestCase
{
    private static function load(string $fixture): array
    {
        return Feed::fromString(file_get_contents(__DIR__ . '/fixtures/' . $fixture))->toArray();
    }

    public function testRss2Parsing(): void
    {
        $rss = self::load('rss2.xml');

        $this->assertSame('The Example Feed', $rss['title']);
        $this->assertSame('https://example.test/', $rss['link']);
        $this->assertCount(3, $rss['item']);
        $this->assertSame('https://example.test/hello', $rss['item'][0]['url']);
        $this->assertSame((string) strtotime('Mon, 15 Dec 2025 10:20:30 +0000'), (string) $rss['item'][0]['timestamp']);
    }

    public function testNamespacedTagsUseLiteralKeys(): void
    {
        $rss = self::load('rss2.xml');

        $this->assertSame('Alice Example', $rss['item'][0]['dc:creator']);
    }

    public function testAttributesBecomeValueMaps(): void
    {
        $rss = self::load('rss2.xml');

        $this->assertSame('urn:uuid:1234', $rss['item'][1]['guid']['value']);
        $this->assertSame('false', $rss['item'][1]['guid']['isPermaLink']);
    }

    public function testAtomParsing(): void
    {
        $feed = self::load('atom10.xml');

        $this->assertSame('Atom Example', $feed['title']);
        $this->assertSame('An atom feed', $feed['subtitle']);
        $this->assertCount(2, $feed['entry']);
        $this->assertSame('https://atom.example.test/one', $feed['entry'][0]['url']);
        $this->assertSame('Bob Atom', $feed['entry'][0]['author']['name']);
        $this->assertStringContainsString('Atom <strong>content</strong>', $feed['entry'][0]['content']['value']);
    }

    public function testAtom03Parsing(): void
    {
        $feed = self::load('atom03.xml');

        $this->assertSame('Atom 0.3 Example', $feed['title']);
        $this->assertSame('Old style atom', $feed['tagline']);
        $this->assertSame('Legacy summary.', $feed['entry']['summary']['value']);
    }

    public function testRdfParsing(): void
    {
        $rss = self::load('rdf.xml');

        $this->assertSame('RDF Example', $rss['title']);
        $this->assertCount(2, $rss['item']);
        $this->assertSame('Carol RDF', $rss['item'][0]['dc:creator']);
        $this->assertSame('2025-12-15T10:20:30+00:00', $rss['item'][0]['dc:date']);
    }

    public function testSingleItemIsNotAList(): void
    {
        $rss = self::load('single.xml');

        $this->assertSame('Only item', $rss['item']['title']);
    }

    public function testBomPrefixedFeedParses(): void
    {
        $xml = "\xEF\xBB\xBF" . file_get_contents(__DIR__ . '/fixtures/rss2.xml');

        $rss = Feed::fromString($xml)->toArray();

        $this->assertSame('The Example Feed', $rss['title']);
    }

    public function testMalformedXmlThrowsFeedException(): void
    {
        $this->expectException(FeedException::class);
        $this->expectExceptionMessageMatches('/Cannot parse feed/');

        Feed::fromString(file_get_contents(__DIR__ . '/fixtures/broken.xml'));
    }

    public function testHtmlDocumentThrowsFeedException(): void
    {
        $this->expectException(FeedException::class);
        $this->expectExceptionMessage('Invalid feed.');

        Feed::fromString(file_get_contents(__DIR__ . '/fixtures/html.xml'));
    }
}
