<?php

declare(strict_types=1);

namespace Feed2Js;

/**
 * Channel/feed header display mode (the classic "chan" query parameter).
 */
enum ChanMode: string
{
    case Off = 'n';
    case Full = 'y';
    case Title = 'title';
    case TitleLinkNo = 'titlelinkno';
    case LinkNo = 'linkno';

    public static function fromRaw(mixed $raw): self
    {
        return is_string($raw) ? (self::tryFrom($raw) ?? self::Off) : self::Off;
    }
}
