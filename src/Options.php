<?php

declare(strict_types=1);

namespace Feed2Js;

/**
 * Validated, normalized render options derived from the feed2js.php query API.
 *
 * @license GNU GPL v2+ (see LICENSE)
 */
final class Options
{
    public function __construct(
        public readonly string $chan = 'n',
        public readonly int $num = 100,
        public readonly int $desc = 0,
        public readonly bool $auth = false,
        public readonly bool $date = false,
        public readonly string|int $tz = 'feed',
        public readonly string $targetWindow = ' target="_self"',
        public readonly string $html = 'n',
        public readonly string $boxId = '',
        public readonly bool $playPodcast = false,
        public readonly string $dateFormat = 'F d, Y h:i:s a',
        public readonly int $tzOffset = 0,
    ) {
    }

    /**
     * @param array<string, mixed> $query typically $_GET
     */
    public static function fromQuery(
        array $query,
        string $dateFormat = 'F d, Y h:i:s a',
        int $tzOffset = 0,
    ): self {
        $html = self::stringParam($query, 'html', 'n');

        $num = (int) ($query['num'] ?? 0);
        if ($num === 0) {
            $num = 100;
        }

        $desc = (int) ($query['desc'] ?? 0);
        if ($html === 'a') {
            $desc = 1;
        }

        $tz = $query['tz'] ?? 'feed';
        if (!is_string($tz) || !is_numeric($tz)) {
            $tz = 'feed';
        } else {
            $tz = $tz + 0;
        }

        $css = isset($query['css']) ? self::sanitizeName((string) $query['css']) : '';
        $targ = isset($query['targ']) ? self::sanitizeName((string) $query['targ']) : 'n';

        return new self(
            chan: self::stringParam($query, 'chan', 'n'),
            num: $num,
            desc: $desc,
            auth: isset($query['au']),
            date: isset($query['date']),
            tz: $tz,
            targetWindow: self::targetWindow($targ),
            html: $html,
            boxId: $css === '' ? '' : '-' . $css,
            playPodcast: self::stringParam($query, 'pc', 'n') === 'y',
            dateFormat: $dateFormat,
            tzOffset: $tzOffset,
        );
    }

    public static function targetWindow(string $targ): string
    {
        if ($targ === '' || $targ === 'n') {
            return ' target="_self"';
        }

        if ($targ === 'y') {
            return ' target="_blank"';
        }

        if ($targ === 'popup') {
            return ' onClick="popupfeed(this.href);return false"';
        }

        return ' target="' . $targ . '"';
    }

    /**
     * Keep identifiers (CSS suffixes, frame target names) to a safe charset.
     */
    public static function sanitizeName(string $value): string
    {
        return (string) preg_replace('/[^A-Za-z0-9_-]/', '', $value);
    }

    private static function stringParam(array $query, string $key, string $default): string
    {
        return isset($query[$key]) ? (string) $query[$key] : $default;
    }
}
