<?php

declare(strict_types=1);

namespace MyVendor\StreetNotices\Interceptor;

use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use Override;
use Ray\Aop\MethodInterceptor;
use Ray\Aop\MethodInvocation;

use function assert;
use function is_scalar;

/**
 * A cached GET is tagged with its query as written, and a purge names the query as the
 * arguments spell it. A query spelled any other way (`shop_id=1`, `shopId=01`) would be
 * cached under a tag no purge reaches, so it is refused with 400, which is never cached.
 */
final class CanonicalQueryInterceptor implements MethodInterceptor
{
    #[Override]
    public function invoke(MethodInvocation $invocation): mixed
    {
        $ro = $invocation->getThis();
        assert($ro instanceof ResourceObject);
        $args = $invocation->getNamedArguments();
        foreach ($ro->uri->query as $name => $value) {
            if ($args->offsetExists($name) && is_scalar($value) && is_scalar($args[$name]) && (string) $value === (string) $args[$name]) {
                continue;
            }

            $ro->code = Code::BAD_REQUEST;
            $ro->body = ['message' => 'Query not in canonical form', 'parameter' => $name];

            return $ro;
        }

        return $invocation->proceed();
    }
}
