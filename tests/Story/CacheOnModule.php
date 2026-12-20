<?php

declare(strict_types=1);

namespace MyVendor\StreetNotices\Story;

use BEAR\RepositoryModule\Annotation\ResourceObjectPool;
use Ray\Di\AbstractModule;
use Ray\Di\Scope;
use Symfony\Component\Cache\Adapter\AdapterInterface;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

/** The resource cache in memory, as production keeps it in a shared pool. */
final class CacheOnModule extends AbstractModule
{
    protected function configure(): void
    {
        $this->bind(AdapterInterface::class)->annotatedWith(ResourceObjectPool::class)->to(ArrayAdapter::class)->in(Scope::SINGLETON);
    }
}
