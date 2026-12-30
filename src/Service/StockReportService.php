<?php
declare(strict_types=1);

namespace App\Service;

use App\Model\Table\ProductsTable;

final class StockReportService
{
    private const CACHE_KEY = 'low-stock-by-category';

    public function __construct(
        private readonly ProductsTable $products,
        private readonly CatalogCache  $cache,
    )
    {
    }

    /**
     * @return list<array{category_id: int, category_name: string, products: int, missing_units: int}>
     */
    public function lowStockByCategory(): array
    {
        return $this->cache->remember(self::CACHE_KEY, fn() => $this->query());
    }

    /**
     * @return list<array{category_id: int, category_name: string, products: int, missing_units: int}>
     */
    private function query(): array
    {
        $rows = $this->products->find('lowStockByCategory')->all()->toList();

        return array_map(fn(array $row) => [
            'category_id' => (int)$row['category_id'],
            'category_name' => $row['category_name'],
            'products' => (int)$row['products'],
            'missing_units' => (int)$row['missing_units'],
        ], $rows);
    }
}
