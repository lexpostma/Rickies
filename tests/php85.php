<?php

// Regression suite: fail on every PHP warning/deprecation and use offline Airtable fixtures.
// Run with both PHP 7.4 and PHP 8.5: php tests/php85.php. No API credentials or network access are required.
error_reporting(E_ALL);
set_error_handler(function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
});
require __DIR__ . '/airtable_fixture.php';

$root = dirname(__DIR__);
chdir($root . '/public_html');
$_SERVER['DOCUMENT_ROOT'] = getcwd();
$_SERVER['SERVER_NAME'] = 'rickies.test';
$_SERVER['REQUEST_URI'] = '/';

function expect($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

// Keep string checks local to the tests. Global PHP 8 polyfills could hide
// accidental use of unsupported functions in the site when testing PHP 7.4.
function testContains($text, $fragment)
{
    return strpos($text, $fragment) !== false;
}

// Each page needs a fresh process because controllers define functions and may exit on redirects.
if (($argv[1] ?? '') === '--page') {
    $page = $argv[2];
    parse_str($argv[3] ?? '', $_GET);
    $_GET += ['view' => $page];
    $_SERVER['REQUEST_URI'] = '/' . $page;
    if ($page === 'unavailable') {
        $GLOBALS['airtable_response'] = false;
        $_GET['view'] = 'main';
    } elseif ($page === 'archive-empty') {
        $GLOBALS['empty_tables'] = ['Picks'];
        $_GET['view'] = 'archive';
    } elseif ($page === 'sitemap-empty') {
        $GLOBALS['empty_tables'] = ['Hosts', 'Rules', 'Picks'];
    } elseif ($page === 'sitemap-unavailable') {
        // A later failure must still allow the error page to send a 503.
        $GLOBALS['failed_table'] = 'Rules';
    }
    // All three latest aliases redirect, while filtered lists render directly.
    $status = in_array($page, ['unavailable', 'sitemap-unavailable'], true) ? 503 : (strpos($page, 'latest') === 0 ? 302 : 200);
    if (strpos($page, 'error-') === 0) $status = (int) substr($page, 6);
    register_shutdown_function(function () use ($status) {
        if (error_get_last() !== null || (http_response_code() ?: 200) !== $status) {
            fwrite(STDERR, "Unexpected PHP error or HTTP status.\n");
            exit(1);
        }
    });
    if (strpos($page, 'error-') === 0) {
        // Match the working directory used when the web server executes an error endpoint.
        chdir($root . '/public_html/error');
        require $status . '.php';
    } elseif ($page === 'chairmen-json') {
        require $root . '/includes/api/chairmen.php';
    } elseif ($page === 'manifest' || strpos($page, 'sitemap') === 0) {
        require ($page === 'manifest' ? 'manifest' : 'sitemap') . '.php';
    } else {
        require 'index.php';
        // The small fixture fits on one page, so every list needs exactly one fetch.
        if (in_array($page, ['wwdc', 'keynote', 'annual', 'ungraded', 'pickies', 'euies'], true)) {
            expect($GLOBALS['requests']['Rickies'] === 1, 'Filtered list fetched twice.');
        }
    }
    exit;
}

require $root . '/includes/functions.php';
date_default_timezone_set('Europe/Amsterdam');

// Date assertions cover both old strftime() paths, relative labels, HTML, and missing fields.
expect(date_to_string_label('2024-06-05', false, true, false, false, false) === 'June 5, 2024', 'Absolute date changed.');
expect(date_to_string_label('2024-06-05', false, true, true, false, false) === '<time datetime="2024-06-05">June 5, 2024</time>', 'HTML date changed.');
expect(date_to_string_label('2024-06-05', false, true, false, 'l F j, Y', false) === 'Wednesday June 5, 2024', 'Custom date changed.');
expect(date_to_string_label('today', 'air') === 'Airs today', 'Today label changed.');
expect(date_to_string_label('yesterday', 'air') === 'Aired yesterday', 'Yesterday label changed.');
expect(date_to_string_label('tomorrow', 'air') === 'Airs tomorrow', 'Tomorrow label changed.');
expect(date_to_string_label('2024-06-05', 'air') === 'Aired on June 5, 2024', 'Past label changed.');
// Compare the prefix position strictly because zero means a match at the start.
expect(strpos(date_to_string_label('+7 days', 'air'), 'Airs on ') === 0, 'Future label changed.');
foreach ([null, false, '', 'invalid date'] as $date) expect(date_to_string_label($date) === '', 'Missing date rendered an epoch date.');
expect(date_to_string_label(0, false, false, false, 'Y-m-d', false) === '1970-01-01', 'Explicit epoch timestamp lost.');
expect(markdown(null) === '', 'Null Markdown was not normalized.');
expect(markdown('**Rickies**') === '<p><strong>Rickies</strong></p>', 'Markdown rendering changed.');
expect(check_key('lookup', ['lookup' => []], 'fallback', 0) === 'fallback', 'Empty lookup needs default.');
expect(check_key('missing', null) === false, 'Missing fields need default.');
expect(check_key(null, []) === false, 'Null key needs default.');
expect(check_key('value', ['value' => null], 0) === 0, 'Null field needs default.');
expect(check_key('value', ['value' => 0], 1) === 0, 'Zero field lost.');
expect(check_key('value', ['value' => false], true) === false, 'False field lost.');
expect(testContains(pick_filter_element(), 'pick_filter_form'), 'Default search modal did not render.');

// Exercise the actual ArrayAccess implementations and pagination, including append and null keys.
$request = $airtable->getContent('Rickies');
$request['offset'] = 'page2';
expect(isset($request['offset']) && $request['offset'] === 'page2', 'Request ArrayAccess failed.');
unset($request['offset']);
expect(!isset($request['offset']), 'Request unset failed.');
$request[] = 'appended';
expect($request[0] === 'appended', 'Request append failed.');
expect($request[null] === null && !isset($request[null]), 'Null read should be safe.');
unset($request[null]);
$response = new TANIOS\Airtable\Response($airtable, $request, '{"records":[],"offset":"page2"}');
expect($response->next() === $request && $request['offset'] === 'page2', 'Pagination failed.');
$response['value'] = 1;
expect(isset($response['value']) && $response['value'] === 1, 'Response ArrayAccess failed.');
unset($response['value']);
expect(!isset($response['value']), 'Response unset failed.');
foreach ([false, null, '', '{bad json', 'null', '[]', 'true', '1'] as $body) {
    $response = new TANIOS\Airtable\Response($airtable, $request, $body);
    expect($response['records'] === null && $response->next() === false, 'Invalid response was not handled.');
    expect(is_string((string) $response), 'Response must stringify after a transport failure.');
}

// Lint every PHP source, including bundled dependencies, with deprecations enabled.
$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
$linted = 0;
foreach ($files as $file) {
    if ($file->getExtension() !== 'php') continue;
    $process = proc_open([PHP_BINARY, '-d', 'error_reporting=-1', '-l', $file->getPathname()], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    $output = stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]);
    foreach ($pipes as $pipe) fclose($pipe);
    expect(proc_close($process) === 0 && !testContains($output, 'Deprecated'), 'Lint failed: ' . $output);
    $linted++;
}

$pages = ['main', 'about', 'trophies', 'api', 'chairmen-json', 'charities', 'apple-events', 'archive', '3j-archive', 'billof', 'charter', 'manifest', 'sitemap', 'sitemap-empty', 'archive-empty', 'leaderboard', '3j-leaderboard', 'wwdc-2024', 'latest', 'unavailable'];
// Cover the filtered lists and both specialised latest redirects.
array_push($pages, 'wwdc', 'keynote', 'annual', 'ungraded', 'pickies', 'euies', 'latest-keynote', 'latest-annual');
// Test a failed second data source separately from a successful empty response.
$pages[] = 'sitemap-unavailable';
foreach ([400, 401, 403, 404, 406, 409, 413, 414, 500, 501, 502, 503, 504] as $code) $pages[] = 'error-' . $code;
$cases = array_map(fn ($page) => [$page, ''], $pages);
$cases[] = ['search', 'search=Rickies&host[]=myke&pick_type[]=regular'];
$cases[] = ['archive', 'search[]=invalid&host[][]=invalid&status[][]=invalid&pick_type[][]=invalid&category[][]=invalid&rickies_event[]=invalid&display[]=invalid'];
// Exercise valid category filters and a malformed scalar route as well as nested filter lists.
$cases[] = ['archive', 'category[]=mac'];
// Filtering out every pick must remove guest-only columns as well.
$cases[] = ['archive', 'category[]=iphone'];
$cases[] = ['main', 'view[]=invalid'];
foreach ($cases as [$page, $query]) {
    $process = proc_open([PHP_BINARY, __FILE__, '--page', $page, $query], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    $output = stream_get_contents($pipes[1]);
    $errors = stream_get_contents($pipes[2]);
    foreach ($pipes as $pipe) fclose($pipe);
    expect(proc_close($process) === 0 && $errors === '', $page . ' failed: ' . $errors);
    // Verify the visible guest list and the combined score, not just a successful status.
    if ($page === 'archive' && $query === 'category[]=iphone') {
        expect(testContains($output, 'No predictions match these filters.'), 'Filtered guests left empty results.');
    } elseif (in_array($page, ['archive', '3j-archive', 'wwdc-2024'], true)) {
        expect(testContains($output, 'Apple announces a new Mac'), $page . ' lost the fixture pick.');
    }
    if ($page === 'archive' && $query === '') {
        expect(testContains($output, 'A guest prediction'), 'Guest prediction missing.');
        expect(substr_count($output, 'class="host with_chart"') === 4, 'Guest has no separate avatar or chart.');
        expect(testContains($output, 'data: [1.5,0.5,0,0]'), 'Combined chart lost guest or fractional scores.');
    } elseif ($page === 'archive' && $query === 'category[]=mac') {
        expect(!testContains($output, 'rickies_chatgpt'), 'Uncategorised guest survived category filter.');
        expect(testContains($output, 'data: [0.5,0.5,0,0]'), 'Filtered score changed.');
    }
    if ($page === 'manifest' || $page === 'chairmen-json') {
        expect(is_array(json_decode($output, true, 512, JSON_THROW_ON_ERROR)), $page . ' emitted invalid JSON.');
    } elseif ($page === 'sitemap-unavailable') {
        // An HTML error response should never be prefixed with a partial sitemap.
        expect(testContains($output, 'Service Unavailable') && !testContains($output, '<urlset'), 'Mixed XML and HTML.');
    } elseif (strpos($page, 'sitemap') === 0) {
        // Each page gets one canonical location even when both sets of rules are present.
        $xml = simplexml_load_string($output);
        expect($xml !== false, 'Sitemap emitted invalid XML.');
        $locations = array_map('strval', $xml->xpath('//*[local-name()="loc"]'));
        expect(count(array_unique($locations)) === count($locations), 'Duplicate sitemap location.');
        if ($page === 'sitemap') expect(in_array('http://rickies.test/charter', $locations, true), 'Missing charter.');
    } elseif (strpos($page, 'latest') !== 0) {
        expect(testContains($output, '<html'), $page . ' did not render HTML.');
    }
}
echo 'Passed on PHP ' . PHP_VERSION . ': ' . $linted . ' files linted, helper/client regressions, and ' . count($cases) . " page scenarios.\n";
