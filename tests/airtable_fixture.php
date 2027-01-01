<?php

namespace TANIOS\Airtable;

// Replace only the transport in this namespace: the production client and controllers still run.
// All records are synthetic, and omitted optional fields exercise PHP 8.5's stricter handling.
function curl_init($url)
{
    return (object) ['url' => $url, 'options' => []];
}

function curl_setopt($curl, $option, $value)
{
    $curl->options[$option] = $value;
    return true;
}

function curl_exec($curl)
{
    if (isset($GLOBALS['airtable_response'])) return $GLOBALS['airtable_response'];
    $table = rawurldecode(basename(parse_url($curl->url, PHP_URL_PATH)));
    // Count requests per page to catch filtered lists accidentally running the latest redirect query.
    $GLOBALS['requests'][$table] = ($GLOBALS['requests'][$table] ?? 0) + 1;
    // Fail after the event list has loaded to check late sitemap errors.
    if ($table === ($GLOBALS['failed_table'] ?? null)) return false;
    if (in_array($table, $GLOBALS['empty_tables'] ?? [], true)) return '{"records":[]}';

    // Use a lookup table so PHP 7.4 and 8.5 render exactly the same synthetic records.
    $tables = [
        'Rickies' => [
            'Name' => 'Keynote Rickies, June 2024', 'Name (short)' => 'WWDC 2024',
            'Rickies type' => 'keynote', 'Event type' => ['WWDC'], 'Special' => 'Rickies',
            'URL' => 'wwdc-2024', 'Status' => ['Completed'],
            'Predictions episode date' => ['2024-06-05'], 'Predictions episode number' => [500],
            'Event name' => 'WWDC', 'Event date' => ['2024-06-10'],
            'Rickies ranking' => 'Myke', 'Flexies ranking' => 'Myke', 'Round Robin order' => 'Myke',
            'Rickies 1st' => 'Myke', 'Flexies 1st' => 'Myke',
            'Days from first Rickies' => 100, 'Days between scoring next Rickies' => 30,
            'Last edit date' => '2024-06-06', 'Rules episode last edited' => '2024-06-06',
        ],
        'Hosts' => [
            'First name' => 'Myke', 'Last name' => 'Hurley', 'Location' => 'London',
            'Which chairman' => 'Keynote Chairman', 'Titles HTML' => ['<b>Chairman</b>'],
            'Other Titles HTML' => [], 'Last edit date' => '2024-06-06',
        ],
        'Rules' => [
            'Rule styled' => 'A **rule**.', 'Rule type' => '1. General', 'Start date' => '2020-01-01',
            'Applied to Rickies' => ['recEvent'], 'Order' => 1, 'Section within type' => 'Rules',
            'id' => 1, 'Last edit date' => '2024-06-06',
        ],
        'Charities' => [
            'Name' => 'St. Jude', 'Donated' => 100, 'Donation date' => '2024-06-06',
            'Website' => 'https://example.com', 'Last edit date' => '2024-06-06',
        ],
        'Apple Events' => [
            'Event' => 'WWDC', 'Event type' => 'WWDC', 'Keynote date' => '2024-06-10',
            'Rickies name' => ['Keynote Rickies'], 'Rickies URL' => ['wwdc-2024'],
            'Last edit date' => '2024-06-06',
        ],
        'Picks' => [
            'id' => 1, 'Pick' => 'Apple announces a new Mac', 'Type' => 'Regular',
            'Type group' => 'Rickies', 'Host name' => ['Myke'], 'Status' => 'Correct',
            // A half-correct prediction should count as exactly one pick in both charts.
            'Round' => 'Round 1', 'Round set' => 1, 'Points' => 1, 'Factor' => 0.5,
            'URL' => ['wwdc-2024'], 'URL anchor of pick' => '#pick1',
            'Category' => ['recCategory'], 'Categories flat' => 'Hardware;Mac',
            'Categories flat (web)' => 'hardware;mac',
            'Rickies name' => ['Keynote Rickies, June 2024'], 'Last edit date' => '2024-06-06',
        ],
        'Pick categories' => [
            'Name' => 'Mac', 'Name (web)' => 'mac', 'Group L1' => 'Hardware', 'Group L1 emoji' => '💻',
        ],
    ];
    $fields = $tables[$table] ?? null;

    // Model a guest like the one in September 2024 and omit optional categories
    // to check both edge cases alongside a regular host.
    if ($table === 'Picks' && ($_GET['view'] ?? '') === 'archive') {
        $guest = array_replace($fields, [
            'id' => 2, 'Pick' => 'A guest prediction', 'Host name' => ['ChatGPT'],
            'URL anchor of pick' => '#pick2', 'Factor' => 1,
        ]);
        unset($guest['Category'], $guest['Categories flat'], $guest['Categories flat (web)']);
        return json_encode(['records' => [
            ['id' => 'recHost', 'fields' => $fields],
            ['id' => 'recGuest', 'fields' => $guest],
        ]]);
    }

    // A Pickies event supplies the charter's own edit date, separate from the Bill.
    if ($table === 'Rickies' && ($_GET['view'] ?? '') === 'sitemap') {
        $fields['Special'] = 'Pickies';
        $fields['Rules episode last edited'] = '2024-06-02';
    }

    // The Pickies archive has its own host list and fractional scores.
    if ($table === 'Picks' && ($_GET['view'] ?? '') === '3j-archive') {
        $fields = array_replace($fields, [
            'Type' => 'Picky', 'Type group' => 'Pickies', 'Host name' => ['Jason'],
            'Points' => -0.7142857142857142,
        ]);
    }
    if ($table === 'Hosts') {
        return json_encode(['records' => array_map(fn ($name) => [
            'id' => $name, 'fields' => array_replace($fields, ['First name' => $name]),
        ], ['Myke', 'Federico', 'Stephen'])]);
    }
    if ($table === 'Rickies states') {
        return json_encode(['records' => array_map(fn ($state) => [
            'id' => $state, 'fields' => ['Name' => $state],
        ], ['Completed', 'Ungraded', 'Live'])]);
    }
    return json_encode(['records' => $fields === null ? [] : [['id' => 'recEvent', 'fields' => $fields]]]);
}
