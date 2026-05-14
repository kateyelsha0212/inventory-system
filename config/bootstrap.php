<?php
/**
 * Application Bootstrap
 * Loaded by every entry-point file via require_once
 */

define('ROOT_PATH', dirname(__DIR__));
define('CONFIG_PATH', ROOT_PATH . '/config');
define('MODELS_PATH', ROOT_PATH . '/models');
define('CONTROLLERS_PATH', ROOT_PATH . '/controllers');
define('VIEWS_PATH', ROOT_PATH . '/views');
define('INCLUDES_PATH', ROOT_PATH . '/includes');

// Load environment
require_once CONFIG_PATH . '/Env.php';
Env::load(ROOT_PATH . '/.env');

// Timezone
date_default_timezone_set(Env::get('APP_TIMEZONE', 'Asia/Manila'));

// Load database
require_once CONFIG_PATH . '/Database.php';

// Simple PSR-4-style autoloader
spl_autoload_register(function (string $class): void {
    $paths = [MODELS_PATH, CONTROLLERS_PATH, INCLUDES_PATH, CONFIG_PATH];
    foreach ($paths as $dir) {
        $file = $dir . '/' . $class . '.php';
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});

// Load helpers & security
require_once INCLUDES_PATH . '/helpers.php';
require_once INCLUDES_PATH . '/Security.php';
require_once INCLUDES_PATH . '/Session.php';

// Start session
Session::start();
