<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

if (! defined('WPPERFORMANCE_DEAKTIVER')) {
    define('WPPERFORMANCE_DEAKTIVER', 'deaktiver');
}

use Deaktiver\Deaktive\DeaktiveRandomUrl;

if (! function_exists('add_filter')) {
    function add_filter($tag, $callback)
    {
        $GLOBALS['deaktiver_test_filters'][$tag][] = $callback;
    }
}

if (! function_exists('add_action')) {
    function add_action($tag, $callback)
    {
        $GLOBALS['deaktiver_test_actions'][$tag][] = $callback;
    }
}

if (! function_exists('get_option')) {
    function get_option($key, $default = false)
    {
        return $GLOBALS['deaktiver_test_options'][$key] ?? $default;
    }
}

if (! function_exists('update_option')) {
    function update_option($key, $value)
    {
        $GLOBALS['deaktiver_test_options'][$key] = $value;
    }
}

if (! function_exists('flush_rewrite_rules')) {
    function flush_rewrite_rules()
    {
        $GLOBALS['deaktiver_test_flushed'] = true;
    }
}

$test = function (callable $assert, string $name) {
    try {
        $assert();
        echo "PASS: {$name}\n";
    } catch (Throwable $e) {
        echo "FAIL: {$name} — {$e->getMessage()}\n";
        exit(1);
    }
};

$test(function () {
    if (! class_exists(DeaktiveRandomUrl::class)) {
        throw new Exception('DeaktiveRandomUrl class missing');
    }
}, 'DeaktiveRandomUrl class exists');

$test(function () {
    $GLOBALS['deaktiver_test_filters'] = [];
    $GLOBALS['deaktiver_test_actions'] = [];
    $GLOBALS['deaktiver_test_options'] = [];
    $GLOBALS['deaktiver_test_flushed'] = false;

    (new DeaktiveRandomUrl)->disable();

    $filters = $GLOBALS['deaktiver_test_filters'];
    if (! isset($filters['wp_enable_random_content_redirect'])) {
        throw new Exception('wp_enable_random_content_redirect filter not added');
    }
    if ($filters['wp_enable_random_content_redirect'][0] !== '__return_false') {
        throw new Exception('filter callback is not __return_false');
    }
    if (! isset($GLOBALS['deaktiver_test_actions']['init'])) {
        throw new Exception('init action not added');
    }
}, 'disable() registers the core filter and the init hook');

$test(function () {
    $GLOBALS['deaktiver_test_options'] = [];
    $GLOBALS['deaktiver_test_flushed'] = false;

    $instance = new DeaktiveRandomUrl;
    $instance->flushRewriteRulesOnce();

    if (! $GLOBALS['deaktiver_test_flushed']) {
        throw new Exception('rewrite rules were not flushed');
    }
    if (get_option(WPPERFORMANCE_DEAKTIVER . '_random_url_flushed') !== 'yes') {
        throw new Exception('flush flag not stored');
    }

    $GLOBALS['deaktiver_test_flushed'] = false;
    $instance->flushRewriteRulesOnce();

    if ($GLOBALS['deaktiver_test_flushed']) {
        throw new Exception('rewrite rules flushed twice');
    }
}, 'rewrite rules flush runs only once');

echo "DeaktiveRandomUrlTest: all tests passed\n";
