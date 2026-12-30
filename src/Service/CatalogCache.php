<?php
declare(strict_types=1);

namespace App\Service;

use App\Model\Behavior\CatalogVersionBehavior;
use Cake\Database\Connection;
use Psr\SimpleCache\CacheInterface;

/**
 * Read-through cache whose keys include the catalog version,
 * so any committed catalog change makes previous entries unreachable.
 */
final class CatalogCache
{
    public function __construct(
        private readonly Connection $connection,
        private readonly CacheInterface $cache,
    ) {
    }

    /**
     * @template T
     * @param callable(): T $compute
     * @return T
     */
    public function remember(string $key, callable $compute): mixed
    {
        $versionedKey = sprintf('v%d:%s', $this->version(), $key);

        $cached = $this->cache->get($versionedKey);
        if ($cached !== null) {
            return $cached;
        }

        $value = $compute();
        $this->cache->set($versionedKey, $value);

        return $value;
    }

    private function version(): int
    {
        return (int)$this->connection
            ->execute(CatalogVersionBehavior::READ_SQL)
            ->fetchColumn(0);
    }
}
