<?php

declare(strict_types=1);

namespace Feed2Js\Tests;

use Feed;
use Feed2Js\ChanMode;
use Feed2Js\HtmlMode;
use Feed2Js\Options;
use Feed2Js\Renderer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RendererTest extends TestCase
{
    private Renderer $renderer;

    protected function setUp(): void
    {
        $this->renderer = new Renderer();
    }

    private function feed(string $fixture): array
    {
        return Feed::fromString(file_get_contents(__DIR__ . '/fixtures/' . $fixture))->toArray();
    }

    public function testBasicRss2Render(): void
    {
        $js = $this->renderer->render($this->feed('rss2.xml'), new Options());

        $this->assertStringStartsWith("document.write('<div class=\"rss-box\">');\n", $js);
        $this->assertStringContainsString("href=\"https://example.test/hello\"", $js);
        $this->assertStringContainsString('Second item', $js);
        $this->assertStringEndsWith("document.write('</ul></div>');\n", $js);
        $this->assertSame(3, substr_count($js, "</li>');"));
        $this->assertStringNotContainsString('rss-title', $js);
    }

    public function testChannelIsEscapedIntoTitle(): void
    {
        $js = $this->renderer->render(
            $this->feed('rss2.xml'),
            new Options(chan: ChanMode::Full)
        );

        $this->assertStringContainsString('The Example Feed</a>', $js);
        $this->assertStringContainsString('Example & friends', $js);
    }

    #[DataProvider('chanModes')]
    public function testChanModes(ChanMode $chan, string $mustContain, ?string $mustNotContain): void
    {
        $js = $this->renderer->render($this->feed('rss2.xml'), new Options(chan: $chan));

        $this->assertStringContainsString($mustContain, $js);

        if ($mustNotContain !== null) {
            $this->assertStringNotContainsString($mustNotContain, $js);
        }
    }

    public static function chanModes(): array
    {
        return [
            'full' => [ChanMode::Full, 'href="https://example.test/"', null],
            'title' => [ChanMode::Title, 'The Example Feed</a>', 'Example & friends'],
            'titlelinkno' => [ChanMode::TitleLinkNo, '<p class="rss-title">The Example Feed</p>', 'href="https://example.test/"'],
            'linkno' => [ChanMode::LinkNo, '<p class="rss-title">The Example Feed<br />', 'href="https://example.test/"'],
        ];
    }

    public function testNumLimitsItems(): void
    {
        $js = $this->renderer->render($this->feed('rss2.xml'), new Options(num: 1));

        $this->assertStringContainsString('Hello', $js);
        $this->assertStringNotContainsString('Second item', $js);
    }

    public function testSingleItemFeedRenders(): void
    {
        $js = $this->renderer->render($this->feed('single.xml'), new Options());

        $this->assertStringContainsString('Only item', $js);
        $this->assertStringContainsString("document.write('</li>');", $js);
    }

    public function testEmptyFeedRendersShellOnly(): void
    {
        $js = $this->renderer->render($this->feed('noitems.xml'), new Options());

        $this->assertStringNotContainsString('<li', $js);
        $this->assertStringContainsString("rss-items", $js);
    }

    public function testQuotesAreSlashEscaped(): void
    {
        $js = $this->renderer->render($this->feed('rss2.xml'), new Options());

        $this->assertStringContainsString('Hello & \\"world\\" — it\\\'s here', $js);
    }

    public function testDescriptionStripsTagsByDefault(): void
    {
        $js = $this->renderer->render($this->feed('rss2.xml'), new Options(desc: 1));

        $this->assertStringContainsString('First item with markup', $js);
        $this->assertStringNotContainsString('<em>markup</em>', $js);
    }

    public function testHtmlModeAPreservesTags(): void
    {
        $options = Options::fromQuery(['html' => 'a']);
        $js = $this->renderer->render($this->feed('rss2.xml'), $options);

        $this->assertStringContainsString('<em>markup<\\/em>', str_replace('</', '<\\/', $js));
    }

    public function testDescriptionTruncationIsMultibyteSafe(): void
    {
        $js = $this->renderer->render($this->feed('rss2.xml'), new Options(desc: 10));

        $this->assertStringContainsString("First item...'", $js);
        $this->assertStringNotContainsString('truncate', $js);
    }

    public function testHtmlModePConvertsNewlines(): void
    {
        $js = $this->renderer->render(
            $this->feed('rss2.xml'),
            new Options(desc: 1, html: HtmlMode::Paragraph)
        );

        $this->assertStringContainsString('Plain second<br />description', $js);
    }

    public function testNegativeDescSuppressesTitle(): void
    {
        $js = $this->renderer->render(
            $this->feed('rss2.xml'),
            new Options(desc: -1)
        );

        $this->assertStringNotContainsString('Hello', $js);
        $this->assertSame(3, substr_count($js, "document.write('<li class=\"rss-item\">');"));
    }

    public function testAuthorVariantsAcrossFormats(): void
    {
        $opts = new Options(auth: true);

        $this->assertStringContainsString('(Alice Example)', $this->renderer->render($this->feed('rss2.xml'), $opts));
        $this->assertStringContainsString('(Bob Atom)', $this->renderer->render($this->feed('atom10.xml'), $opts));
        $this->assertStringContainsString('(Carol RDF)', $this->renderer->render($this->feed('rdf.xml'), $opts));
        $this->assertStringNotContainsString('rss-item-auth', $this->renderer->render($this->feed('rss2.xml'), new Options()));
    }

    public function testFeedDatesAcrossFormats(): void
    {
        $opts = new Options(date: true);

        $this->assertStringContainsString(
            'Mon, 15 Dec 2025 10:20:30 +0000',
            $this->renderer->render($this->feed('rss2.xml'), $opts)
        );
        $this->assertStringContainsString(
            '2025-12-15 10:20:30',
            $this->renderer->render($this->feed('atom10.xml'), $opts)
        );
        $this->assertStringContainsString(
            '2025-12-15 10:20:30',
            $this->renderer->render($this->feed('rdf.xml'), $opts)
        );
    }

    public function testDateConversionWithTzOffset(): void
    {
        $js = $this->renderer->render(
            $this->feed('rss2.xml'),
            new Options(date: true, tz: 2, tzOffset: 0)
        );

        $this->assertStringContainsString('December 15, 2025 12:20:30 pm', $js);
    }

    public function testAtomChannelUsesAlternateLinkAndSubtitle(): void
    {
        $js = $this->renderer->render($this->feed('atom10.xml'), new Options(chan: ChanMode::Full));

        $this->assertStringContainsString('href="https://atom.example.test/"', $js);
        $this->assertStringContainsString('An atom feed', $js);
    }

    public function testAtomEntryContentAndSummaryFallbacks(): void
    {
        $js = $this->renderer->render($this->feed('atom10.xml'), new Options(desc: 1));

        $this->assertStringContainsString('Atom content one', $js);
        $this->assertStringContainsString('Atom summary two', $js);
    }

    public function testTitlelessItemGetsDetailsLink(): void
    {
        $js = $this->renderer->render($this->feed('rss2.xml'), new Options());

        $this->assertStringContainsString(
            'href="urn:uuid:no-link" target="_self">&laquo;details&raquo;</a>',
            $js
        );
    }

    public function testGuidIsUsedWhenNoLink(): void
    {
        $js = $this->renderer->render($this->feed('rss2.xml'), new Options());

        $this->assertStringContainsString('urn:uuid:no-link', $js);
    }

    public function testPodcastEnclosuresRender(): void
    {
        $js = $this->renderer->render($this->feed('rss2.xml'), new Options(playPodcast: true));

        $this->assertStringContainsString('ep1.mp3', $js);
        $this->assertStringContainsString('ep1.ogg', $js);
        $this->assertStringContainsString('pod-play-box', $js);
    }

    public function testSingleEnclosureRenders(): void
    {
        $js = $this->renderer->render($this->feed('single.xml'), new Options(playPodcast: true));

        $this->assertStringContainsString('solo.mp3', $js);
    }

    public function testEmbeddedCloseScriptIsNeutralized(): void
    {
        $xml = str_replace(
            'Second item',
            'XSS &lt;/script&gt;&lt;script&gt;alert(1)&lt;/script&gt;',
            file_get_contents(__DIR__ . '/fixtures/rss2.xml')
        );
        $feed = Feed::fromString($xml)->toArray();

        $js = $this->renderer->render($feed, new Options());

        $this->assertStringNotContainsString('</script>', $js);
        $this->assertStringContainsString('<\\/script>', $js);
    }

    public function testCssSuffixAppliesToBoxClass(): void
    {
        $js = $this->renderer->render($this->feed('noitems.xml'), new Options(boxId: '-dark'));

        $this->assertStringStartsWith("document.write('<div class=\"rss-box-dark\">');\n", $js);
    }

    public function testErrorOutputEscapesSource(): void
    {
        $js = $this->renderer->renderError('https://x.test/"onclick="evil', new Options());

        $this->assertStringContainsString('&quot;onclick=&quot;evil', $js);
        $this->assertStringNotContainsString('"onclick="evil', $js);
        $this->assertStringContainsString('Feed failed', $js);
    }

    public function testRestrictedOutput(): void
    {
        $js = $this->renderer->renderRestricted('https://evil.test/feed', new Options(), '.example.org');

        $this->assertStringContainsString('allowed only', $js);
        $this->assertStringContainsString('.example.org', $js);
    }

    public function testJavaScriptSchemeItemLinkIsBlocked(): void
    {
        $feed = Feed::fromString(str_replace(
            'https://example.test/second',
            'javascript:alert(1)',
            file_get_contents(__DIR__ . '/fixtures/rss2.xml')
        ))->toArray();

        $js = $this->renderer->render($feed, new Options());

        $this->assertStringNotContainsString('javascript:', $js);
    }

    public function testGuidTakesOverWhenLinkSchemeBlocked(): void
    {
        $feed = Feed::fromString(str_replace(
            'https://example.test/second',
            'data:text/html,<script>alert(1)</script>',
            file_get_contents(__DIR__ . '/fixtures/rss2.xml')
        ))->toArray();

        $js = $this->renderer->render($feed, new Options());

        $this->assertStringNotContainsString('data:', $js);
        $this->assertStringContainsString('href="urn:uuid:1234"', $js);
    }

    public function testJavaScriptSchemeChannelLinkIsBlocked(): void
    {
        $feed = Feed::fromString(str_replace(
            '<link>https://example.test/</link>',
            '<link>javascript:alert(document.domain)</link>',
            file_get_contents(__DIR__ . '/fixtures/rss2.xml')
        ))->toArray();

        $js = $this->renderer->render($feed, new Options(chan: ChanMode::Full));

        $this->assertStringNotContainsString('javascript:', $js);
        $this->assertStringContainsString('<p class="rss-title"><a class="rss-title" href=""', $js);
    }
}
