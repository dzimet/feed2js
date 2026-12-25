<?php
// access configuration settings
require_once('feed2js.config.php');
require_once('Feed.inc.php');

if (is_file(__DIR__ . '/vendor/autoload.php')) {
	require_once __DIR__ . '/vendor/autoload.php';
} else {
	require_once __DIR__ . '/src/Util.php';
}

use Feed2Js\Util;

// Get variables from input

$src   = isset($_GET['src']) && is_string($_GET['src']) ? $_GET['src'] : '';
$chan  = (string) ($_GET['chan'] ?? 'y');
$num   = (string) ($_GET['num'] ?? 0);
$desc  = (string) ($_GET['desc'] ?? 1);
$auth  = isset($_GET['au']) ? 'y' : 'n';
$date  = (string) ($_GET['date'] ?? 'n');
$tz    = (string) ($_GET['tz'] ?? 'feed');
$targ  = (string) ($_GET['targ'] ?? 'n');
$html  = (string) ($_GET['html'] ?? 'n');
$utf   = (string) ($_GET['utf'] ?? 'y');
$rss_box_id = (string) ($_GET['css'] ?? $_GET['rss_box_id'] ?? '');
$pc    = (string) ($_GET['pc'] ?? 'n');

// trap for missing src param for the feed
if (!$src || !preg_match('#^https?://#i', $src))
{
	header('Content-Type: text/html; charset=UTF-8');
	die('Feed URL missing, incomplete, or not valid. Must start with http:// or https:// and be a valid URL');
}

// update to full descriptions for html turned on
if ($html=='a') $desc = 0;

// build parameter string for the feed2js url
$options = '';
$html_options = '';
if ($chan != 'n')
    $options .= "&chan=$chan";
if ($num  != 0)
    $options .= "&num=$num";
if ($desc != 0)
    $options .= "&desc=$desc";
if ($auth != 'n')
    $options .= "&au=$auth";
if ($date != 'n')
    $options .= "&date=$date";
if ($tz   != 'feed')
    $options .= "&tz=$tz";
if ($targ != 'n')
    $options .= "&targ=$targ";
if ($html != 'n')
    $html_options = "&html=$html";
if ($utf  == 'y')
    $options .= '&utf=y';
if ($rss_box_id != '')
    $options .= "&css=$rss_box_id";
if ($pc   == 'y')
    $options .= '&pc=y';


$rss_str = "feed2js.php?src=" . urlencode($src) . $options . $html_options;

$noscript_rss_str = "feed2js.php?src=" . urlencode($src) . $options .  '&html=y';
?>

<!DOCTYPE html>
<html lang="en">
<head>
	<meta http-equiv="content-type" content="text/html; charset=<?php echo $utf == 'y' ? 'utf-8' : 'iso-8859-1'?>">
	<title>Feed Sneak Preview</title>
	<link rel="stylesheet" href="style/basic1.css">

	<style type="text/css">
     body {background-color:#fff; margin: 12px;}
     h1  { font-family: Verdana, Arial, Helvetica, sans-serif;
         margin-bottom:0;}
     p, li { font-family: Verdana, Arial, Helvetica, sans-serif;
         font-size: 13px; color:#444; margin:0 0 1em;}
    </style>

    <script src="popup.js" type="text/javascript"></script>

</head>
<body>

    <div id="main">
        <h1>Look At Your Feed</h1>
        <p>Below is a preview of your feed using a basic style (learn how to
            customize this via the Feed2JS style pages). If this looks like the
            correct content and display, close this window and use the
            <strong>Generate JavaScript</strong> button to create your own web page code.</p>

        <script language="JavaScript" src="<?php echo Util::e($rss_str)?>"></script>
        <noscript>
            <a href="<?php echo Util::e($noscript_rss_str)?>">View Feed</a>
        </noscript>

        <div align="center">
            <form>
                <input type="button" value="Close Window" onClick="self.close()">

            </form>
        </div>

    </div>
</body>
</html>
