<?php

declare(strict_types=1);

namespace Deaktiver\Deaktive;

use Deaktiver\Deaktive\Base\DeaktiveBase;

/**
 * Strip the PHP X-Powered-By response header.
 */
class DeaktivePoweredBy extends DeaktiveBase
{
    /**
     * Remove X-Powered-By as early as possible, then again on send_headers.
     *
     * Calling header_remove() after output has started (e.g. a page cache)
     * triggers a PHP warning, so both attempts are gated by headers_sent().
     */
    public function disable(): void
    {
        $this->removePoweredByHeader();

        add_action('send_headers', [$this, 'removePoweredByHeader'], 0);
    }

    /**
     * Drop X-Powered-By when headers can still be modified.
     */
    public function removePoweredByHeader(): void
    {
        if (headers_sent() || ! function_exists('header_remove')) {
            return;
        }

        header_remove('x-powered-by');
    }
}
