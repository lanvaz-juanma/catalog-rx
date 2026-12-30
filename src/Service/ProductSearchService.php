<?php
declare(strict_types=1);

namespace App\Service;

use App\Model\Behavior\CatalogVersionBehavior;
use App\Model\Table\ProductsTable;
use Psr\SimpleCache\CacheInterface;

/**
 * Catalog search with a read-through cache keyed by catalog version.
 */
final class ProductSearchService
{
    public function __construct(
        private readonly ProductsTable $products,
        private readonly CacheInterface $cache,
    ) {
    }

    /**
     * @return array{data: list<array<string, mixed>>, meta: array<string, int>}
     */
    public function search(ProductSearchCriteria $criteria): array
    {
        $key = sprintf('v%d:%s', $this->catalogVersion(), $criteria->cacheKey());

        $cached = $this->cache->get($key);
        if ($cached !== null) {
            return $cached;
        }

        $result = $this->query($criteria);
        $this->cache->set($key, $result);

        return $result;
    }

    /**
     * @return array{data: list<array<string, mixed>>, meta: array<string, int>}
     */
    private function query(ProductSearchCriteria $criteria): array
    {
        $query = $this->products->find(
            'search',
            term: $criteria->term,
            categoryId: $criteria->categoryId,
            brandId: $criteria->brandId,
            minPrice: $criteria->minPrice,
            maxPrice: $criteria->maxPrice,
        );

        $total = $query->count();
        $products = $query
            ->orderBy(['Products.name' => 'ASC'])
            ->limit($criteria->limit)
            ->page($criteria->page)
            ->all();

        return [
            'data' => array_map(fn ($product) => $product->toArray(), $products->toList()),
            'meta' => [
                'page' => $criteria->page,
                'per_page' => $criteria->limit,
                'total' => $total,
                'pages' => (int)ceil($total / $criteria->limit),
            ],
        ];
    }

    private function catalogVersion(): int
    {
        return (int)$this->products->getConnection()
            ->execute(CatalogVersionBehavior::READ_SQL)
            ->fetchColumn(0);
    }
}
