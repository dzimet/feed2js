<?php

declare(strict_types=1);

namespace Feed2Js;

/**
 * HTML handling mode for item descriptions (the classic "html" query parameter).
 */
enum HtmlMode: string
{
    /** Strip all HTML tags. */
    case Plain = 'n';

    /** Allow feed HTML through, and force full descriptions. */
    case Allow = 'a';

    /** Strip tags but convert newlines to <br />. */
    case Paragraph = 'p';

    public static function fromRaw(mixed $raw): self
    {
        return is_string($raw) ? (self::tryFrom($raw) ?? self::Plain) : self::Plain;
    }
}
