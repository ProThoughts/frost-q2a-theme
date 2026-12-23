<?php
/*
	Frost theme for Question2Answer: settings, colours, icons and the few database queries the theme needs.
	Used by qa-theme.php and by the frost-settings plugin.

	License: GPLv2 or later
*/

if (!defined('QA_VERSION')) { // don't allow this page to be requested directly from browser
	header('Location: ../../');
	exit;
}

if (!defined('FROST_VERSION')) {
	define('FROST_VERSION', '1.0.0');
}

require_once QA_INCLUDE_DIR . 'util/string.php';


/**
 * First letter of a name, in capitals.
 */
function frost_initial($text)
{
	$letter = qa_substr(trim($text), 0, 1);

	return function_exists('mb_strtoupper') ? mb_strtoupper($letter, 'UTF-8') : strtoupper($letter);
}


/**
 * Text on one line, cut after a whole word if it is too long.
 */
function frost_one_line($text, $length)
{
	$text = trim((string)preg_replace('/\s+/u', ' ', $text));
	$short = qa_substr($text, 0, $length);

	return $short === $text ? $text : preg_replace('/[\s.,;:]*\S*$/u', '', $short) . '…';
}


/**
 * Settings and their defaults. The theme works without the plugin: an option that was never saved is empty.
 */
function frost_opt($name)
{
	$defaults = array(
		'brand' => 'blue', // key from frost_presets(), or 'custom'
		'custom' => '#0172ab',
		'mode' => 'auto', // auto, light or dark
		'font' => 'inter', // inter or system
		'tagline' => '',
		'hills' => '1',
		'icons' => '1',
		'welcome' => '1',
		'help' => '1',
		'cats' => '1',
		'tags' => '1',
		'users' => '1',
		'related' => '1',
	);

	$value = (string)qa_opt('frost_' . $name);

	return $value === '' && isset($defaults[$name]) ? $defaults[$name] : $value;
}


/**
 * Theme colours: name and colour. White text is easy to read on every one.
 */
function frost_presets()
{
	return array(
		'blue' => array('Snow blue', '#0172ab'),
		'teal' => array('Teal', '#0b7470'),
		'green' => array('Green', '#2c7440'),
		'plum' => array('Plum', '#7a4a8c'),
		'slate' => array('Slate', '#3f648a'),
		'copper' => array('Copper', '#9a4f27'),
	);
}


/**
 * The chosen theme colour as a hex code. A custom colour that is too light for white text is darkened
 * until it reads well.
 */
function frost_accent()
{
	$presets = frost_presets();
	$key = frost_opt('brand');

	if ($key !== 'custom') {
		return isset($presets[$key]) ? $presets[$key][1] : $presets['blue'][1];
	}

	$hex = frost_opt('custom');

	return preg_match('/^#[0-9a-f]{6}$/i', $hex) ? frost_readable($hex) : $presets['blue'][1];
}


/**
 * Darken a colour until white text on it is easy to read (contrast of at least 5.4 to 1).
 */
function frost_readable($hex)
{
	$rgb = array(hexdec(substr($hex, 1, 2)), hexdec(substr($hex, 3, 2)), hexdec(substr($hex, 5, 2)));

	for ($i = 0; $i < 60; $i++) {
		$light = 0;
		foreach (array(0.2126, 0.7152, 0.0722) as $n => $weight) {
			$c = $rgb[$n] / 255;
			$light += $weight * ($c <= 0.03928 ? $c / 12.92 : pow(($c + 0.055) / 1.055, 2.4));
		}
		if (1.05 / ($light + 0.05) >= 5.4) {
			break;
		}
		foreach ($rgb as $n => $c) {
			$rgb[$n] = $c * 0.96;
		}
	}

	return sprintf('#%02x%02x%02x', round($rgb[0]), round($rgb[1]), round($rgb[2]));
}


/**
 * Icon as inline SVG, drawn for this theme on a 24 x 24 grid as one stroked path each.
 * Paired tags only, because Q2A's output() removes the slash from <path/>.
 */
function frost_svg($name)
{
	$paths = array(
		'activity' => 'M3 12h4l3-8 4 16 3-8h4',
		'home' => 'M4 11l8-7 8 7v9h-5v-6H9v6H4z',
		'questions' => 'M3 4h18v12h-9l-5 5v-5H3zM8 8.5h8M8 12h5',
		'hot' => 'M12 2c1 4 6 6 6 12a6 6 0 0 1-12 0c0-2 1-4 2-5 0 2 1 3 2 3 1-3 0-6 2-10z',
		'unanswered' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18zM9.5 9.5a2.5 2.5 0 1 1 3.5 2.3c-.7.4-1 .9-1 1.7M12 17v.1',
		'tag' => 'M3 3h8l10 10-8 8L3 11zM7.5 7.5v.1',
		'categories' => 'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z',
		'user' => 'M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM2 21c0-4 3-6 7-6s7 2 7 6M16 3.5a4 4 0 0 1 0 7M18 15.5c2.5.8 4 2.7 4 5.5',
		'ask' => 'M12 4v16M4 12h16',
		'page' => 'M6 3h8l4 4v14H6zM14 3v4h4M9 12h6M9 16h6',
		'person' => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4 21c0-4 3.5-6 8-6s8 2 8 6',
		'menu' => 'M3 6h18M3 12h18M3 18h18',
		'search' => 'M10 17a7 7 0 1 0 0-14 7 7 0 0 0 0 14zM15 15l6 6',
		'say' => 'M3 4h18v12h-9l-5 5v-5H3z',
		'flag' => 'M5 22V3h14l-4 5 4 5H5',
		'edit' => 'M4 20l1-5L16 4l4 4L9 19z',
		'hide' => 'M3 3l18 18M10 6a9 9 0 0 1 12 6 14 14 0 0 1-3 4M6 8a13 13 0 0 0-4 4 10 10 0 0 0 14 5',
		'link' => 'M10 14a5 5 0 0 0 7 0l3-3a5 5 0 0 0-7-7l-1 1M14 10a5 5 0 0 0-7 0l-3 3a5 5 0 0 0 7 7l1-1',
		'close' => 'M5 11h14v10H5zM8 11V8a4 4 0 0 1 8 0v3',
		'bin' => 'M4 7h16M9 7V4h6v3M6 7l1 14h10l1-14',
		'help' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18zM12 7v6M12 16.5v.1',
		'top' => 'M7 4h10v6a5 5 0 0 1-10 0zM7 6H3c0 3 1 5 4 5M17 6h4c0 3-1 5-4 5M12 15v5M8 20h8',
		'info' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18zM12 11v6M12 7.5v.1',
		'tip' => 'M9 18h6M10 21h4M8 15a6 6 0 1 1 8 0v0H8z',
		'check' => 'M3 13l6 6L21 5',
		'rss' => 'M4 11a9 9 0 0 1 9 9M4 4a16 16 0 0 1 16 16M5 19v.1',
	);

	return isset($paths[$name]) ? '<svg class="fr-i" viewBox="0 0 24 24" aria-hidden="true"><path d="' . $paths[$name] . '"></path></svg>' : '';
}


/**
 * All categories in the admin's order: id => title, about, url, count, parent.
 */
function frost_categories()
{
	static $categories = null;

	if ($categories !== null) {
		return $categories;
	}

	$categories = array();

	if (!qa_using_categories()) {
		return $categories;
	}

	$rows = qa_db_read_all_assoc(qa_db_query_sub('SELECT categoryid, parentid, title, content, qcount, backpath FROM ^categories ORDER BY position LIMIT 1000'));

	foreach ($rows as $row) {
		$categories[$row['categoryid']] = array(
			'id' => $row['categoryid'],
			'parent' => $row['parentid'],
			'title' => $row['title'],
			'about' => (string)$row['content'],
			'count' => (int)$row['qcount'],
			'url' => qa_path_html('questions/' . implode('/', array_reverse(explode('/', $row['backpath'])))),
		);
	}

	return $categories;
}


/**
 * The most used tags (tag => number of questions), read once per page.
 */
function frost_popular_tags()
{
	static $tags = null;

	if ($tags === null) {
		$tags = qa_using_tags() ? qa_db_single_select(qa_db_popular_tags_selectspec(0, 10)) : array();
	}

	return $tags;
}
