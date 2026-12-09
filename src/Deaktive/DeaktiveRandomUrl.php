<?php

declare(strict_types=1);

namespace Deaktiver\Deaktive;

use Deaktiver\Deaktive\Base\DeaktiveBase;

class DeaktiveRandomUrl extends DeaktiveBase
{
    public function disable(): void
    {
        add_filter('wp_enable_random_content_redirect', '__return_false');

        add_action('init', [$this, 'flushRewriteRulesOnce']);
    }

    /**
     * Rewrite rules for /random/ are stored in the database,
     * flush them once after the option is enabled.
     */
    public function flushRewriteRulesOnce(): void
    {
        if (get_option(WPPERFORMANCE_DEAKTIVER . '_random_url_flushed') !== 'yes') {
            flush_rewrite_rules();
            update_option(WPPERFORMANCE_DEAKTIVER . '_random_url_flushed', 'yes');
        }
    }
}
