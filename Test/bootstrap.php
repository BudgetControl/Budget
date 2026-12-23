<?php declare(strict_types=1);

/**
 * Minimal bootstrap for the test suite.
 *
 * Deliberately does NOT load bootstrap/app.php: that file requires a .env
 * file and a configured database connection, which are not available in CI.
 * Everything the tests below need comes from the Composer autoloader
 * (src/ + config/helpers.php are registered in composer.json).
 */

require __DIR__ . '/../vendor/autoload.php';
