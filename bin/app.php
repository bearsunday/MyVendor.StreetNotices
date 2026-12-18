<?php

declare(strict_types=1);

use MyVendor\StreetNotices\Bootstrap;

require dirname(__DIR__) . '/vendor/autoload.php';
exit((new Bootstrap())(getenv('BEAR_CONTEXT') ?: (PHP_SAPI === 'cli' ? 'cli-hal-api-app' : 'hal-api-app'), $GLOBALS, $_SERVER));
