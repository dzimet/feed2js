<?php
/*  Feed2JS : RSS feed to JavaScript src file

    ABOUT
    This PHP script will take an RSS/Atom feed as the value of src="..."
    and return a JavaScript file that can be linked remotely from any
    other web page. Output includes site title, link, and description
    as well as item title, link, and description, with these outputs
    controlled by extra parameters.

    Developed by Alan Levine, initially released 13.may.2004
    http://cogdogblog.com/

    CODE (maintained fork):
    https://github.com/dzimet/feed2js

    ORIGINAL (archived):
    https://github.com/cogdog/feed2js

    Feed2JS makes use of a modified version of rss-php from
    https://github.com/dg/rss-php

    ------------- small print ---------------------------------------
    GNU General Public License
    Copyright (C) 2004-2013 Alan Levine
    This program is free software; you can redistribute it and/or
    modify it under the terms of the GNU General Public License
    as published by the Free Software Foundation; either version 2
    of the License, or (at your option) any later version.

    This program is distributed in the hope that it will be useful,
    but WITHOUT ANY WARRANTY; without even the implied warranty of
    MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
    GNU General Public License for more details
    http://www.gnu.org/licenses/gpl.html
    ------------- small print ---------------------------------------

 */

declare(strict_types=1);

// SETUP ----------------------------------------------------
// Access configuration settings
require_once __DIR__ . '/feed2js.config.php';
require_once __DIR__ . '/Feed.inc.php';

if (is_file(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
} else {
    require_once __DIR__ . '/src/Options.php';
    require_once __DIR__ . '/src/Renderer.php';
}

use Feed2Js\Options;
use Feed2Js\Renderer;

Feed::$cacheDir    = __DIR__ . '/cache';
Feed::$cacheExpire = CACHE_AGE;

// ERROR CHECKING FOR NO SOURCE -------------------------------

$script_msg = '';
$src = $_GET['src'] ?? '';
$src = is_string($src) ? $src : '';

// Trap for missing/bad src param; use a dummy one so it gets displayed.
if (
    $src === ''
    || (!str_starts_with($src, 'http://') && !str_starts_with($src, 'https://'))
) {
    $src = 'http://' . ($_SERVER['SERVER_NAME'] ?? 'localhost')
        . dirname((string) ($_SERVER['PHP_SELF'] ?? '/')) . '/nosource.php';
}

// Validate and canonicalize the feed URL (blocks <script> injection and
// other filter-flagged nonsense). Query strings are preserved.
$parsed = filter_var($src, FILTER_VALIDATE_URL, FILTER_FLAG_PATH_REQUIRED);
$feedUrl = false;
if ($parsed !== false) {
    $parts = parse_url($parsed);
    $host = isset($parts['host'])
        ? filter_var($parts['host'], FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)
        : false;

    if ($host !== false) {
        $feedUrl = $parts['scheme'] . '://' . $host
            . (isset($parts['port']) ? ':' . $parts['port'] : '')
            . strip_tags($parts['path'] ?? '/')
            . (isset($parts['query']) ? '?' . preg_replace('/[^A-Za-z0-9=&%_.~\-]/', '', $parts['query']) : '');
    }
}

$options = Options::fromQuery(
    $_GET,
    $date_format ?? 'F d, Y h:i:s a',
    $tz_offset ?? 0
);
$renderer = new Renderer();

// PARSE FEED and GENERATE OUTPUT -------------------------------

$str = null;
$feedcheck_str = '';
$rss = false;

// Check if site has a setting to restrict to a url
if ($feedUrl !== false && isset($restrict_url) && $restrict_url !== '') {
    $srcHost = preg_replace('#^https?://#i', '', $feedUrl);
    $slashPos = strpos($srcHost, '/');
    if ($slashPos !== false) {
        $srcHost = substr($srcHost, 0, $slashPos);
    }

    if (substr($srcHost, -strlen($restrict_url)) !== $restrict_url) {
        $str = $renderer->renderRestricted($feedUrl, $options, $restrict_url);
    }
}

if ($feedUrl === false && $str === null) {
    $str = $renderer->renderError((string) $src, $options, $script_msg);
}

if ($str === null) {
    try {
        $rss_o = Feed::load($feedUrl);
        $rss = $rss_o->toArray();
    } catch (Throwable $e) {
        $rss = false;
    }

    if (!$rss) {
        $str = $renderer->renderError($feedUrl, $options, $script_msg);
    } else {
        $feedcheck_str = "feed2js_ck = true;\n\n";
        $str = $renderer->render($rss, $options);
    }
}

// Render as JavaScript
header('Content-Type: application/javascript; charset=utf-8');

echo $feedcheck_str . $str;
