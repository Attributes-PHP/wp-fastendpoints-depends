<?php

/**
 * Include core bootstrap for an integration test suite
 *
 * WordPress itself is provided by wp-env, which sets the WP_TESTS_DIR
 * environment variable inside the container. To run the integration tests:
 *
 * npm install
 * npm run test:integration
 */
$argv = $GLOBALS['argv'] ?? [];

// Bootstrap WordPress when the wp-env test environment is available.
if (getenv('WP_TESTS_DIR') !== false && file_exists(getenv('WP_TESTS_DIR').'/includes/bootstrap.php')) {
    require_once getenv('WP_TESTS_DIR').'/includes/functions.php';

    /**
     * Manually load the plugin being tested.
     */
    function _manually_load_plugin()
    {
        // Force register autoloader
        if (! defined('REST_REQUEST')) {
            define('REST_REQUEST', true);
        }
        require dirname(__DIR__).'/fastendpoints-depends.php';
    }

    tests_add_filter('muplugins_loaded', '_manually_load_plugin');

    require_once getenv('WP_TESTS_DIR').'/includes/bootstrap.php';

    /*
     * WP 6.9+ defers _wp_cron() to the shutdown hook, which reads
     * $_SERVER['REQUEST_URI']. CLI requests don't have it, so default it
     * to keep the warning from being raised as an error on shutdown.
     */
    add_action(
        'shutdown',
        function () {
            $_SERVER['REQUEST_URI'] = $_SERVER['REQUEST_URI'] ?? '/';
        },
        -PHP_INT_MAX,
    );

    return;
}

// Pointed at integration tests while wp-env isn't running, meaning WordPress is nowhere to be found.
if (in_array('--group=integration', $argv, true)) {
    echo
        PHP_EOL,
        'ERROR: Integration tests require the wp-env test environment to be running.'.PHP_EOL,
        'Start it with: npm install && npm run test:integration'.PHP_EOL,
        PHP_EOL;
    exit(1);
}

define('ABSPATH', dirname(__DIR__).'/');
