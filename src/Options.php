<?php

declare(strict_types=1);

namespace Feed2Js;

/**
 * Validated, normalized render options derived from the feed2js.php query API.
 *
 * @license GNU GPL v2+ (see LICENSE)
 */
final readonly class Options
{
    /** Absolute timezone offset bounds accepted for the "tz" parameter, in hours. */
    private const MAX_TZ_HOURS = 26;

    public function __construct(
        public ChanMode $chan = ChanMode::Off,
        public int $num = 100,
        public int $desc = 0,
        public bool $auth = false,
        public bool $date = false,
        public string|int|float $tz = 'feed',
        public string $targetWindow = ' target="_self"',
        public HtmlMode $html = HtmlMode::Plain,
        public string $boxId = '',
        public bool $playPodcast = false,
        public string $dateFormat = 'F d, Y h:i:s a',
        public int $tzOffset = 0,
    ) {
    }

    /**
     * @param array<string, mixed> $query typically $_GET; non-scalar values are ignored
     */
    public static function fromQuery(
        array $query,
        string $dateFormat = 'F d, Y h:i:s a',
        int $tzOffset = 0,
    ): self {
        $query = array_filter($query, is_scalar(...));

        $html = HtmlMode::fromRaw($query['html'] ?? null);

        $num = (int) ($query['num'] ?? 0);
        if ($num === 0) {
            $num = 100;
        }

        $desc = (int) ($query['desc'] ?? 0);
        if ($html === HtmlMode::Allow) {
            $desc = 1;
        }

        $css = isset($query['css']) ? self::sanitizeName((string) $query['css']) : '';
        $targ = isset($query['targ']) ? self::sanitizeName((string) $query['targ']) : 'n';

        return new self(
            chan: ChanMode::fromRaw($query['chan'] ?? null),
            num: $num,
            desc: $desc,
            auth: isset($query['au']),
            date: isset($query['date']),
            tz: self::normalizeTz($query['tz'] ?? null),
            targetWindow: self::targetWindow($targ),
            html: $html,
            boxId: $css === '' ? '' : '-' . $css,
            playPodcast: (string) ($query['pc'] ?? 'n') === 'y',
            dateFormat: $dateFormat,
            tzOffset: $tzOffset,
        );
    }

    public static function targetWindow(string $targ): string
    {
        return match ($targ) {
            '', 'n' => ' target="_self"',
            'y' => ' target="_blank"',
            'popup' => ' onClick="popupfeed(this.href);return false"',
            default => ' target="' . $targ . '"',
        };
    }

    /**
     * Keep identifiers (CSS suffixes, frame target names) to a safe charset.
     */
    public static function sanitizeName(string $value): string
    {
        return (string) preg_replace('/[^A-Za-z0-9_-]/', '', $value);
    }

    private static function normalizeTz(mixed $raw): string|int|float
    {
        if (!is_string($raw) || !is_numeric($raw)) {
            return 'feed';
        }

        $hours = $raw + 0;
        if (!is_finite((float) $hours) || abs($hours) > self::MAX_TZ_HOURS) {
            return 'feed';
        }

        return $hours;
    }
}
