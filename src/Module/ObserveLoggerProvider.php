<?php

declare(strict_types=1);

namespace MyVendor\StreetNotices\Module;

use BEAR\RepositoryModule\Annotation\CacheLog;
use Koriym\SemanticLogger\SemanticLoggerInterface;
use Override;
use Ray\Di\ProviderInterface;

/**
 * Gives the unannotated logger the cache log's instance, so one request writes one tree.
 * Binding it with toInstance() splits the tree per process: the compiled injector serializes the binding.
 *
 * @implements ProviderInterface<SemanticLoggerInterface>
 */
final class ObserveLoggerProvider implements ProviderInterface
{
    public function __construct(
        #[CacheLog]
        private readonly SemanticLoggerInterface $logger,
    ) {
    }

    #[Override]
    public function get(): SemanticLoggerInterface
    {
        return $this->logger;
    }
}
