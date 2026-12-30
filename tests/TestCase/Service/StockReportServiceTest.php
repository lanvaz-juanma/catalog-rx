<?php
declare(strict_types=1);

namespace App\Test\TestCase\Service;

use App\Model\Table\ProductsTable;
use App\Service\CatalogCache;
use App\Service\StockReportService;
use Cake\Cache\Engine\ArrayEngine;
use Cake\TestSuite\TestCase;

class StockReportServiceTest extends TestCase
{
    protected array $fixtures = ['app.Categories', 'app.Brands', 'app.Products'];

    private ProductsTable $products;

    private StockReportService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $products = $this->getTableLocator()->get('Products');
        assert($products instanceof ProductsTable);
        $this->products = $products;

        $cache = new ArrayEngine();
        $cache->init();
        $this->service = new StockReportService(
            $this->products,
            new CatalogCache($this->products->getConnection(), $cache),
        );
    }

    public function testSummarizesActiveProductsBelowMinimumStock(): void
    {
        $this->createProduct('SKU-001', stock: 2, minimumStock: 10);
        $this->createProduct('SKU-002', stock: 5, minimumStock: 5);
        $this->createProduct('SKU-003', stock: 0, minimumStock: 3, active: false);

        $this->assertSame([[
            'category_id' => 1,
            'category_name' => 'Herramientas',
            'products' => 1,
            'missing_units' => 8,
        ]], $this->service->lowStockByCategory());
    }

    private function createProduct(string $sku, int $stock, int $minimumStock, bool $active = true): void
    {
        $this->products->saveOrFail($this->products->newEntity([
            'sku' => $sku,
            'name' => 'Product ' . $sku,
            'slug' => strtolower($sku),
            'category_id' => 1,
            'brand_id' => 1,
            'price' => '10.00',
            'stock' => $stock,
            'minimum_stock' => $minimumStock,
            'active' => $active,
        ]));
    }
}
