<?php

declare(strict_types=1);

namespace Feed2Js\Tests;

use Feed2Js\ChanMode;
use Feed2Js\HtmlMode;
use Feed2Js\Options;
use PHPUnit\Framework\TestCase;

final class OptionsTest extends TestCase
{
    public function testDefaults(): void
    {
        $o = Options::fromQuery([]);

        $this->assertSame(ChanMode::Off, $o->chan);
        $this->assertSame(100, $o->num);
        $this->assertSame(0, $o->desc);
        $this->assertFalse($o->auth);
        $this->assertFalse($o->date);
        $this->assertSame('feed', $o->tz);
        $this->assertSame(' target="_self"', $o->targetWindow);
        $this->assertSame(HtmlMode::Plain, $o->html);
        $this->assertSame('', $o->boxId);
        $this->assertFalse($o->playPodcast);
    }

    public function testChanEnumMapping(): void
    {
        $this->assertSame(ChanMode::Full, Options::fromQuery(['chan' => 'y'])->chan);
        $this->assertSame(ChanMode::Title, Options::fromQuery(['chan' => 'title'])->chan);
        $this->assertSame(ChanMode::LinkNo, Options::fromQuery(['chan' => 'linkno'])->chan);
        $this->assertSame(ChanMode::Off, Options::fromQuery(['chan' => 'bogus'])->chan);
    }

    public function testHtmlEnumMappingAndDescriptionCoupling(): void
    {
        $this->assertSame(HtmlMode::Paragraph, Options::fromQuery(['html' => 'p'])->html);
        $this->assertSame(HtmlMode::Plain, Options::fromQuery(['html' => 'bogus'])->html);

        $o = Options::fromQuery(['html' => 'a', 'desc' => '5']);
        $this->assertSame(HtmlMode::Allow, $o->html);
        $this->assertSame(1, $o->desc);
    }

    public function testNumZeroBecomesSafeMaximum(): void
    {
        $this->assertSame(100, Options::fromQuery(['num' => '0'])->num);
        $this->assertSame(7, Options::fromQuery(['num' => '7'])->num);
    }

    public function testPresenceFlags(): void
    {
        $o = Options::fromQuery(['au' => '', 'date' => 'y', 'pc' => 'y']);

        $this->assertTrue($o->auth);
        $this->assertTrue($o->date);
        $this->assertTrue($o->playPodcast);
    }

    public function testTimezoneParsing(): void
    {
        $this->assertSame(2, Options::fromQuery(['tz' => '2'])->tz);
        $this->assertSame(-5, Options::fromQuery(['tz' => '-5'])->tz);
        $this->assertSame('feed', Options::fromQuery(['tz' => 'bogus'])->tz);
        $this->assertSame('feed', Options::fromQuery(['tz' => 'feed'])->tz);
    }

    public function testAbsurdTimezonesFallBackToFeed(): void
    {
        $this->assertSame('feed', Options::fromQuery(['tz' => '99'])->tz);
        $this->assertSame('feed', Options::fromQuery(['tz' => '-99'])->tz);
        $this->assertSame('feed', Options::fromQuery(['tz' => '1e999'])->tz);
        $this->assertSame('feed', Options::fromQuery(['tz' => 'INF'])->tz);
    }

    public function testArrayQueryValuesAreIgnored(): void
    {
        $o = Options::fromQuery([
            'src' => ['evil', 'values'],
            'chan' => ['y', 'y'],
            'num' => ['5'],
            'pc' => 'y',
        ]);

        $this->assertSame(ChanMode::Off, $o->chan);
        $this->assertSame(100, $o->num);
        $this->assertTrue($o->playPodcast);
    }

    public function testTargetWindowVariants(): void
    {
        $this->assertSame(' target="_blank"', Options::fromQuery(['targ' => 'y'])->targetWindow);
        $this->assertSame(
            ' onClick="popupfeed(this.href);return false"',
            Options::fromQuery(['targ' => 'popup'])->targetWindow
        );
        $this->assertSame(
            ' target="sidebar"',
            Options::fromQuery(['targ' => 'sidebar'])->targetWindow
        );
    }

    public function testCssSuffixIsSanitized(): void
    {
        $o = Options::fromQuery(['css' => 'dark"><script>alert(1)</script']);

        $this->assertSame('-darkscriptalert1script', $o->boxId);
    }

    public function testTargetNameIsSanitized(): void
    {
        $o = Options::fromQuery(['targ' => 'x" onmouseover="evil()']);

        $this->assertSame(' target="xonmouseoverevil"', $o->targetWindow);
    }
}
