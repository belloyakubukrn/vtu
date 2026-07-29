<?php
/**
 * Application configuration.
 */
if (!defined('VTU_ROOT')) {
    define('VTU_ROOT', dirname(__DIR__));
}

define('VTU_APP_NAME', 'MYVTU');
define('VTU_TIMEZONE', 'Africa/Lagos');

/**
 * Public site URL for API docs, webhooks, and external callbacks.
 * No trailing slash. Used for:
 *   - API docs base URL
 *   - PaymentPoint webhook URL ({base}/paymentpoint-webhook.php)
 *
 * Local XAMPP:  http://localhost
 * Hostinger:    https://yourdomain.com  (change before going live)
 *
 * Leave empty ('') to auto-detect from the current request host.
 */
define('VTU_PUBLIC_BASE_URL', 'http://localhost');

date_default_timezone_set(VTU_TIMEZONE);
