<?php

declare(strict_types=1);

namespace Feed2Js;

/**
 * Turns a parsed feed array (Feed::toArray() shape) into the classic
 * document.write() JavaScript that Feed2JS embeds in web pages.
 *
 * @license GNU GPL v2+ (see LICENSE)
 */
final class Renderer
{
    public function render(array $rss, Options $o): string
    {
        $str = "document.write('<div class=\"rss-box" . $o->boxId . "\">');\n";

        $link = self::safeUrl(self::checkLink($rss['link'] ?? ''));
        $title = addslashes(self::stripReturns(self::checkArray($rss['title'] ?? '')));
        $description = addslashes(self::stripReturns(strip_tags(self::checkArray(
            $rss['description'] ?? $rss['subtitle'] ?? ''
        ))));

        $header = match ($o->chan) {
            ChanMode::Off => '',
            ChanMode::Full => "document.write('<p class=\"rss-title\"><a class=\"rss-title\" href=\"" .
                $link . '"' . $o->targetWindow . '>' . $title .
                "</a><br /><span class=\"rss-item\">" . $description . "</span></p>');\n",
            ChanMode::Title => "document.write('<p class=\"rss-title\"><a class=\"rss-title\" href=\"" .
                $link . '"' . $o->targetWindow . '>' . $title . "</a></p>');\n",
            ChanMode::TitleLinkNo => "document.write('<p class=\"rss-title\">" . $title . "</p>');\n",
            ChanMode::LinkNo => "document.write('<p class=\"rss-title\">" . $title .
                "<br /><span class=\"rss-item\">" . $description . "</span></p>');\n",
        };
        $str .= $header;

        $str .= "document.write('<ul class=\"rss-items\">');\n";

        $items = $rss['item'] ?? $rss['entry'] ?? [];
        if ($items !== [] && !array_is_list($items)) {
            $items = [$items];
        }
        $items = array_slice($items, 0, $o->num);

        foreach ($items as $item) {
            $str .= $this->renderItem($item, $o);
        }

        $out = $str . "document.write('</ul></div>');\n";

        // Prevent embedded content from closing the host page's <script> block.
        return preg_replace('#</script#i', '<\\/script', $out);
    }

    public function renderError(string $src, Options $o, string $message = ''): string
    {
        $safeSrc = htmlspecialchars($src, ENT_QUOTES);

        return "document.write('<div class=\"rss-box" . $o->boxId .
            "\"><p class=\"rss-item\">" . $message .
            "<em>Error:</em> Feed failed! Causes may be (1) No data found for RSS feed $safeSrc; " .
            '(2) There are no items available for this feed; ' .
            '(3) The RSS feed does not validate.<br /><br /> Please verify that the URL ' .
            "<a href=\"$safeSrc\">$safeSrc</a> works first in your browser and that the feed passes a " .
            '<a href="https://validator.w3.org/feed/check.cgi?url=' . urlencode($src) .
            '">validator test</a>.</p></div>\');' . "\n";
    }

    public function renderRestricted(string $src, Options $o, string $restrictUrl): string
    {
        $safeSrc = htmlspecialchars($src, ENT_QUOTES);

        return "document.write('<div class=\"rss-box" . $o->boxId .
            "\"><p class=\"rss-item\"><em>Error:</em> on feed <strong>" . $safeSrc .
            '</strong>. Feeds are allowed only from URLs from the sites http://*' .
            htmlspecialchars($restrictUrl, ENT_QUOTES) . ' and https://*' .
            htmlspecialchars($restrictUrl, ENT_QUOTES) . "</p></div>');\n";
    }

    private function renderItem(array $item, Options $o): string
    {
        $moreLink = '';
        $authorStr = '';

        if ($o->auth) {
            $author = $item['dc']['creator'] ?? $item['dc:creator']
                ?? $item['author_name'] ?? $item['author']['name'] ?? null;
            if ($author !== null) {
                $authorStr = ' <span class="rss-item-auth">(' .
                    addslashes(strip_tags(self::checkArray($author))) . ')</span>';
            }
        }

        $myUrl = $this->resolveItemUrl($item);

        if ($o->desc < 0) {
            $str = "document.write('<li class=\"rss-item\">');\n";
        } elseif (!empty($item['title'])) {
            $myTitle = addslashes(self::stripReturns(self::checkArray($item['title'])));

            if ($myUrl !== false) {
                $str = "document.write('<li class=\"rss-item\"><a class=\"rss-item\" href=\"" .
                    trim($myUrl) . '"' . $o->targetWindow . '>' . $myTitle .
                    '</a>' . $authorStr . "<br />');\n";
            } else {
                $str = "document.write('<li class=\"rss-item\">" . $myTitle . ' ' .
                    $authorStr . "<br />');\n";
            }
        } else {
            $str = "document.write('<li class=\"rss-item\">');\n";

            if ($myUrl !== false) {
                $moreLink = ' <a class="rss-item" href="' . trim($myUrl) . '"' .
                    $o->targetWindow . '>&laquo;details&raquo;</a>';
            }
        }

        if ($o->date) {
            $prettyDate = $this->formatDate($item, $o);
            $str .= "document.write('<span class=\"rss-date\">$prettyDate</span><br />');\n";
        }

        if ($o->playPodcast && isset($item['enclosure']) && is_array($item['enclosure'])) {
            $enclosures = isset($item['enclosure'][0]) ? $item['enclosure'] : [$item['enclosure']];

            $str .= "document.write('<div class=\"pod-play-box\">');\n";
            foreach ($enclosures as $enclosure) {
                $url = trim((string) ($enclosure['url'] ?? ''));
                $str .= "document.write('<a class=\"pod-play\" href=\"" . addslashes($url) .
                    '" title="Play Now" target="_blank"><em>Play</em> <span> ' .
                    substr($url, -3) . "</span></a> ');\n";
            }
            $str .= "document.write('</div>');\n";
        }

        if ($o->desc !== 0) {
            $myBlurb = $this->itemBlurb($item);

            if ($o->html !== HtmlMode::Allow) {
                $myBlurb = strip_tags($myBlurb);
            }

            $linefeed = $o->html === HtmlMode::Paragraph ? '<br />' : ' ';
            if ($o->desc > 1) {
                $myBlurb = mb_substr($myBlurb, 0, $o->desc, 'UTF-8') . '...';
            }

            $str .= "document.write('" . addslashes(self::stripReturns($myBlurb, $linefeed)) . "');\n";
        }

        return $str . "document.write('$moreLink</li>');\n";
    }

    private function resolveItemUrl(array $item): string|false
    {
        $candidates = [];

        if (isset($item['link']) && is_array($item['link'])) {
            $candidates[] = (string) ($item['url'] ?? self::checkLink($item['link']));
        } elseif (isset($item['link'])) {
            $candidates[] = (string) $item['link'];
        }

        if (isset($item['guid'])) {
            $candidates[] = (string) self::checkArray($item['guid']);
        }

        foreach ($candidates as $candidate) {
            $safe = self::safeUrl($candidate);
            if ($safe !== '') {
                return addslashes($safe);
            }
        }

        return false;
    }

    /**
     * Block script-bearing URL schemes (javascript:, data:, vbscript:, ...)
     * from being emitted into clickable href attributes.
     */
    private static function safeUrl(string $url): string
    {
        $url = trim($url);
        if ($url === '') {
            return '';
        }

        if (preg_match('#^([a-z][a-z0-9+.-]*):#i', $url, $match) === 1) {
            $scheme = strtolower($match[1]);
            if (!in_array($scheme . ':', ['http:', 'https:', 'mailto:', 'ftp:', 'urn:'], true)) {
                return '';
            }
        }

        return $url;
    }

    private function formatDate(array $item, Options $o): string
    {
        if ($o->tz === 'feed') {
            if (isset($item['pubDate'])) {
                return (string) self::checkArray($item['pubDate']);
            }

            foreach (['published', 'issued', 'updated'] as $tag) {
                if (isset($item[$tag])) {
                    return str_replace(['T', 'Z'], [' ', ' '], (string) self::checkArray($item[$tag]));
                }
            }

            if (isset($item['dc']['date']) || isset($item['dc:date'])) {
                $prettyDate = str_replace('T', ' ', (string) self::checkArray(
                    $item['dc']['date'] ?? $item['dc:date']
                ));
                return substr($prettyDate, 0, -6);
            }

            return 'n/a';
        }

        $ts = $item['date_timestamp'] ?? $item['timestamp'] ?? null;
        if ($ts === null || $ts === '') {
            foreach (['pubDate', 'published', 'issued', 'updated'] as $tag) {
                if (!empty($item[$tag])) {
                    $ts = strtotime((string) self::checkArray($item[$tag]));
                    break;
                }
            }

            if (($ts === null || $ts === '') && (isset($item['dc']['date']) || isset($item['dc:date']))) {
                $ts = strtotime((string) self::checkArray($item['dc']['date'] ?? $item['dc:date']));
            }

            if ($ts === null || $ts === '' || $ts === false) {
                $ts = time();
            }
        }

        return date($o->dateFormat, ((int) $ts) - $o->tzOffset + ((int) ($o->tz * 3600)));
    }

    private function itemBlurb(array $item): string
    {
        if (isset($item['atom_content'])) {
            $content = (string) $item['atom_content'];
            if ($content === 'A') {
                $content = (string) self::checkArray($item['description'] ?? '');
            }

            return html_entity_decode($content, ENT_NOQUOTES, 'UTF-8');
        }

        foreach (['summary', 'description', 'content'] as $tag) {
            if (isset($item[$tag])) {
                return html_entity_decode(
                    (string) self::checkArray($item[$tag]),
                    ENT_NOQUOTES,
                    'UTF-8'
                );
            }
        }

        return '';
    }

    private static function checkArray(mixed $field): mixed
    {
        if (is_array($field)) {
            return $field['value'] ?? '';
        }

        return $field;
    }

    private static function checkLink(mixed $field): string
    {
        if (is_array($field)) {
            if (isset($field['value'])) {
                return (string) $field['value'];
            }

            $first = '';
            foreach ($field as $link) {
                if (!is_array($link)) {
                    continue;
                }

                if (($link['type'] ?? '') === 'text/html') {
                    return (string) ($link['href'] ?? '');
                }

                $rel = $link['rel'] ?? '';
                if ($first === '' && ($rel === '' || $rel === 'alternate')) {
                    $first = (string) ($link['href'] ?? '');
                }

                if ($first === '' && !empty($link['href'])) {
                    $first = (string) $link['href'];
                }
            }

            return $first;
        }

        return (string) $field;
    }

    private static function stripReturns(string $text, string $linefeed = ' '): string
    {
        $normalized = str_replace(["\r\n", "\r"], "\n", $text);
        $lines = preg_split('/\n+/', $normalized) ?: [];

        $lines = array_map(
            static fn (string $line): string => trim((string) preg_replace('/[ \t]+/', ' ', $line)),
            $lines
        );

        return implode($linefeed, $lines);
    }
}
