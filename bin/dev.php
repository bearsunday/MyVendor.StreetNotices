<?php

declare(strict_types=1);

use MyVendor\StreetNotices\Bootstrap;

require dirname(__DIR__) . '/vendor/autoload.php';
exit((new Bootstrap())('cli-dev-hal-api-app', $GLOBALS, $_SERVER));
