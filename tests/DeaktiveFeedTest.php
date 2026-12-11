<?php

declare(strict_types=1);

use Deaktiver\Deaktive\DeaktiveFeed;

require_once __DIR__ . '/bootstrap.php';

$GLOBALS['deaktiver_test_actions'] = [];
$GLOBALS['deaktiver_test_redirects'] = [];

/**
 * Capture an action callback without booting WordPress.
 *
 * @param mixed $callback Callback supplied by the plugin.
 */
function add_action(string $hook, $callback, int $priority = 10): void
{
    $GLOBALS['deaktiver_test_actions'][$hook][] = [
        'callback' => $callback,
        'priority' => $priority,
    ];
}

/**
 * Accept action removals outside the behavior covered by this test.
 *
 * @param mixed $callback Callback supplied by the plugin.
 */
function remove_action(string $hook, $callback, int $priority = 10): void
{
}

/**
 * Accept filters outside the behavior covered by this test.
 *
 * @param mixed $callback Callback supplied by the plugin.
 */
function add_filter(string $hook, $callback): void
{
}

/**
 * Return a stable site URL for redirect assertions.
 */
function site_url(): string
{
    return 'https://example.test';
}

/**
 * Record redirects instead of sending HTTP headers.
 */
function wp_redirect(string $location): bool
{
    $GLOBALS['deaktiver_test_redirects'][] = $location;

    return true;
}

$feed = new DeaktiveFeed;
$feed->disable();

$hooks = [
    'do_feed',
    'do_feed_rdf',
    'do_feed_rss',
    'do_feed_rss2',
    'do_feed_atom',
    'do_feed_rss2_comments',
    'do_feed_atom_comments',
];

foreach ($hooks as $hook) {
    if (! isset($GLOBALS['deaktiver_test_actions'][$hook][0]['callback'])) {
        throw new RuntimeException("No callback registered for {$hook}.");
    }

    call_user_func_array($GLOBALS['deaktiver_test_actions'][$hook][0]['callback'], []);
}

$expectedRedirects = array_fill(0, count($hooks), 'https://example.test');
if ($GLOBALS['deaktiver_test_redirects'] !== $expectedRedirects) {
    throw new RuntimeException('Every feed callback must redirect to the site URL.');
}

echo "PASS feed callbacks redirect to the site URL without callback errors\n";
