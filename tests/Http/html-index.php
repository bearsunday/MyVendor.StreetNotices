<?php

declare(strict_types=1);

use MyVendor\StreetNotices\Bootstrap;
use MyVendor\StreetNotices\Http\HtmlEntryModule;
use MyVendor\StreetNotices\Injector;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

// A notice or warning while rendering would otherwise end up in the page body with the expected status code.
set_error_handler(static function (int $severity, string $message, string $file, int $line): never {
    throw new ErrorException($message, 0, $severity, $file, $line);
});

putenv('STREET_NOTICES_DB_DSN=sqlite:' . dirname(__DIR__, 2) . '/var/db/html.sqlite3');
exit((new Bootstrap())->run(Injector::getOverrideInstance('html-app', new HtmlEntryModule()), $GLOBALS, $_SERVER));
