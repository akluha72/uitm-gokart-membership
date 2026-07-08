<?php
/**
 * Velocity Karting Club - global configuration.
 */

// Buffer output so header()/redirects work even after HTML has started
// rendering (pages include the shared header, then may redirect).
if (!ob_get_level()) {
    ob_start();
}

define('SITE_NAME', 'Velocity Karting Club');
define('BASE_URL', '/lutfi-uitm-php-project');   // change when deploying to hosting

define('DB_HOST', 'localhost');
define('DB_NAME', 'velocity_karting');
define('DB_USER', 'root');
define('DB_PASS', '');

// Secret used to sign the "remember me" cookie (change on deployment)
define('APP_SECRET', 'vkc-2026-ict600-secret-key');

date_default_timezone_set('Asia/Kuala_Lumpur');
