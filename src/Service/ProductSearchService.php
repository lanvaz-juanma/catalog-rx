<?php
declare(strict_types=1);

namespace App\Service;

use App\Model\Table\ProductsTable;

/**
 * Catalog search with a read-through cache keyed by catalog version.
 */
final class ProductSearchService
{
    public function __construct(
        private readonly ProductsTable $products,
        private readonly CatalogCache  $cache,
    )
    {
    }

    public function search(ProductSearchCriteria $criteria): array
    {
        return $this->cache->remember($criteria->cacheKey(), fn() => $this->query($criteria));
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
            'data' => array_map(fn($product) => $product->toArray(), $products->toList()),
            'meta' => [
                'page' => $criteria->page,
                'per_page' => $criteria->limit,
                'total' => $total,
                'pages' => (int)ceil($total / $criteria->limit),
            ],
        ];
    }
}
