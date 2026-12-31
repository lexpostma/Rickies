<?php

require_once $_SERVER['DOCUMENT_ROOT'] . '/../includes/functions.php';
$airtable_sorting = [['field' => 'Last edit date', 'direction' => 'desc']];

function sitemap_date($timestamp)
{
	return date('c', strtotime($timestamp));
}

function sitemap_url($url, $date, $priority = '0.5', $frequency = 'monthly')
{
	$output =
		'
	<url>
		<loc>' .
		domain_url() .
		$url .
		'</loc>
		<lastmod>' .
		sitemap_date($date) .
		'</lastmod>
		<changefreq>' .
		$frequency .
		'</changefreq>
		<priority>' .
		$priority .
		'</priority>
	</url>';

	return $output;
}

// Delay output until all Airtable requests succeed. A late failure must still be
// able to send a 503 page without a partial XML document or a headers-sent warning.
$sitemap = '';

// Data for home, Rickies and filtered Rickies
$rickies_events__params = [
	'sort' => $airtable_sorting,
];
include '../includes/data_controllers/event_data_controller.php';
$home = $latest = $latest_keynote = $latest_annual = $ungraded_filter = $wwdc_filter = $pickies_filter = $euies_filter = true;

foreach ($rickies_events__array as $event) {
	if (isset($home)) {
		$sitemap .= sitemap_url('/', $event['last_edited'], '0.8');
		unset($home);
	}

	if (isset($latest)) {
		$sitemap .= sitemap_url('/latest', $event['last_edited'], '0.7');
		$sitemap .= sitemap_url('/charities', $event['last_edited'], '0.7');
		$sitemap .= sitemap_url('/api', $event['last_edited'], '0.7');
		unset($latest);
	}
	if ($event['type'] == 'keynote' && isset($latest_keynote)) {
		$sitemap .= sitemap_url('/latest-keynote', $event['last_edited']);
		$sitemap .= sitemap_url('/apple-events', $event['last_edited']);
		$sitemap .= sitemap_url('/keynote', $event['last_edited'], '0.3');
		unset($latest_keynote);
	}
	if ($event['type'] == 'annual' && isset($latest_annual)) {
		$sitemap .= sitemap_url('/latest-annual', $event['last_edited']);
		$sitemap .= sitemap_url('/annual', $event['last_edited'], '0.3');
		unset($latest_annual);
	}
	if ($event['event_type'] == 'WWDC' && isset($wwdc_filter)) {
		$sitemap .= sitemap_url('/wwdc', $event['last_edited'], '0.3');
		unset($wwdc_filter);
	}
	if ($event['status'] == 'Ungraded' && isset($ungraded_filter)) {
		$sitemap .= sitemap_url('/ungraded', $event['last_edited'], '0.4');
		unset($ungraded_filter);
	}
	if ($event['special'] == 'Pickies' && isset($pickies_filter)) {
		$sitemap .= sitemap_url('/pickies', $event['last_edited'], '0.2', 'yearly');
		// Only the Pickies supply the charter date. The Bill has its own rules below.
		$sitemap .= sitemap_url('/charter', $event['last_edited_rules'], '0.2', 'yearly');
		unset($pickies_filter);
	}
	if ($event['special'] == 'EUies' && isset($euies_filter)) {
		$sitemap .= sitemap_url('/euies', $event['last_edited'], '0.2', 'monthly');
		unset($euies_filter);
	}
	if ($event['status'] == 'Ungraded' || $event['status'] == 'Live') {
		$sitemap .= sitemap_url('/' . $event['url_name'], $event['last_edited']);
	} else {
		$sitemap .= sitemap_url('/' . $event['url_name'], $event['last_edited'], '0.4', 'never');
	}
}

// Rules data for /billof
$rules__params = [
	'maxRecords' => 1,
	'sort' => $airtable_sorting,
];
include '../includes/data_controllers/rules_data_controller.php';
// Empty rule results must not index with array_key_first()'s null result on PHP 8.5.
if ($rules__array !== []) {
	$latest_rules = reset($rules__array);
	$sitemap .= sitemap_url('/billof', $latest_rules[0]['last_edited'], '0.7');
}

// Host data for /leaderboard
$hosts_data__params = [
	'fields' => ['First name', 'Full name', 'Last edit date'],
	'filterByFormula' => 'AND( {Host type} = "Official" )',
	'sort' => $airtable_sorting,
	'maxRecords' => 1,
];
include '../includes/data_controllers/hosts_data_controller.php';
// An empty host response has no first key; avoid PHP 8.5's null-offset deprecation.
if ($hosts_data__array !== []) {
	$latest_host = reset($hosts_data__array);
	$sitemap .= sitemap_url('/leaderboard', $latest_host['last_edited'], '0.7', 'always');
}

// Host data for /3j-leaderboard
$hosts_data__params = [
	'fields' => ['First name', 'Full name', 'Last edit date'],
	'filterByFormula' => 'AND( {Host type} = "Triple J" )',
	'sort' => $airtable_sorting,
	'maxRecords' => 1,
];
include '../includes/data_controllers/hosts_data_controller.php';
// An empty host response has no first key; avoid PHP 8.5's null-offset deprecation.
if ($hosts_data__array !== []) {
	$latest_host = reset($hosts_data__array);
	$sitemap .= sitemap_url('/3j-leaderboard', $latest_host['last_edited'], '0.2', 'always');
}

// Picks data for /archive
$picks_data__params = [
	'filterByFormula' => 'AND(
			Pick,
			{Host name},
			Type,
			{Round set},
			Published = TRUE(),
			OR(
				Special="Rickies",
				Special="Pre-Rickies"
			)
		)',
	'sort' => $airtable_sorting,
	'maxRecords' => 1,
];
include '../includes/data_controllers/picks_data_controller.php';

// An empty archive has no first key; PHP 8.5 deprecates using that null as an offset.
foreach ($picks_data__array as $host_picks) {
	foreach ($host_picks as $picks) {
		if (!empty($picks)) {
			$sitemap .= sitemap_url('/archive', $picks[0]['last_edited'], '0.5', 'weekly');
			$sitemap .= sitemap_url('/3j-archive', $picks[0]['last_edited'], '0.2', 'monthly');
			break 2;
		}
	}
}

// Use existing source paths so PHP warnings cannot corrupt the XML sitemap.
// Date for /about
$about = max([filemtime('../includes/view_controllers/about_controller.php'), filemtime('../includes/views/about.php')]);
$sitemap .= sitemap_url('/about', date('c', $about), '0.5', 'yearly');

// Date for /trophies
$trophies = max([
	filemtime('../includes/view_controllers/trophies_controller.php'),
	filemtime('../includes/views/trophies.php'),
	filemtime('../includes/trophies-magtricky.php'),
	filemtime('../includes/trophies-tricky.html'),
	filemtime('../includes/trophies-ricky.html'),
	filemtime('../includes/trophies-others.html'),
]);
$sitemap .= sitemap_url('/trophies', date('c', $trophies), '0.5', 'yearly');
// Send a single complete XML response, independent of PHP's output buffering settings.
header('Content-type: application/xml');
echo '<?xml version="1.0" encoding="UTF-8"?>',
	'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', $sitemap, '</urlset>';
