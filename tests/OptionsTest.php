<?php

declare(strict_types=1);

namespace Feed2Js\Tests;

use Feed2Js\Options;
use PHPUnit\Framework\TestCase;

final class OptionsTest extends TestCase
{
    public function testDefaults(): void
    {
        $o = Options::fromQuery([]);

        $this->assertSame('n', $o->chan);
        $this->assertSame(100, $o->num);
        $this->assertSame(0, $o->desc);
        $this->assertFalse($o->auth);
        $this->assertFalse($o->date);
        $this->assertSame('feed', $o->tz);
        $this->assertSame(' target="_self"', $o->targetWindow);
        $this->assertSame('', $o->boxId);
        $this->assertFalse($o->playPodcast);
    }

    public function testNumZeroBecomesSafeMaximum(): void
    {
        $this->assertSame(100, Options::fromQuery(['num' => '0'])->num);
        $this->assertSame('7', (string) Options::fromQuery(['num' => '7'])->num);
    }

    public function testHtmlModeAForcesFullDescription(): void
    {
        $this->assertSame(1, Options::fromQuery(['html' => 'a', 'desc' => '5'])->desc);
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

        $this->assertSame(
            '-darkscriptalert1script',
            $o->boxId
        );
    }

    public function testTargetNameIsSanitized(): void
    {
        $o = Options::fromQuery(['targ' => 'x" onmouseover="evil()']);

        $this->assertSame(' target="xonmouseoverevil"', $o->targetWindow);
    }
}
