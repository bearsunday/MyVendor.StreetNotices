<?php

declare(strict_types=1);

namespace MyVendor\StreetNotices\Exception;

use LogicException;

/** The production context starts only with the origin the forms are checked against. */
final class MissingAllowedOriginException extends LogicException
{
}
