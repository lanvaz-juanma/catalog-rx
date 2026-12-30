<?php
declare(strict_types=1);

namespace App\Test\TestCase\Service;

use App\Model\Table\ProductsTable;
use App\Service\CatalogCache;
use App\Service\ProductSearchCriteria;
use App\Service\ProductSearchService;
use Cake\Cache\Engine\ArrayEngine;
use Cake\TestSuite\TestCase;

class ProductSearchServiceTest extends TestCase
{
    protected array $fixtures = ['app.Categories', 'app.Brands', 'app.Products'];

    private ProductsTable $products;

    private ProductSearchService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $products = $this->getTableLocator()->get('Products');
        assert($products instanceof ProductsTable);
        $this->products = $products;

        $cache = new ArrayEngine();
        $cache->init();
        $this->service = new ProductSearchService(
            $this->products,
            new CatalogCache($this->products->getConnection(), $cache),
        );

        $this->createProduct('SKU-001', 'Hammer 1');
        $this->createProduct('SKU-002', 'Hammer 2');
        $this->createProduct('SKU-003', 'Drill 3');
    }

    public function testFiltersByTerm(): void
    {
        $result = $this->service->search(new ProductSearchCriteria(term: 'hammer'));

        $this->assertSame(['Hammer 1', 'Hammer 2'], array_column($result['data'], 'name'));
        $this->assertSame(2, $result['meta']['total']);
    }

    public function testPaginates(): void
    {
        $result = $this->service->search(new ProductSearchCriteria(page: 2, limit: 2));

        $this->assertSame(['Hammer 2'], array_column($result['data'], 'name'));
        $this->assertSame(['page' => 2, 'per_page' => 2, 'total' => 3, 'pages' => 2], $result['meta']);
    }

    public function testRepeatedSearchIsServedFromCache(): void
    {
        $criteria = new ProductSearchCriteria(term: 'hammer');
        $this->service->search($criteria);

        // Bypasses the ORM: the catalog changes but its version does not.
        $this->insertProductWithoutBumpingVersion('SKU-004', 'Hammer 4');

        $this->assertSame(2, $this->service->search($criteria)['meta']['total']);
    }

    public function testCatalogChangeInvalidatesCache(): void
    {
        $criteria = new ProductSearchCriteria(term: 'hammer');
        $this->service->search($criteria);

        $this->createProduct('SKU-004', 'Hammer 4');

        $this->assertSame(3, $this->service->search($criteria)['meta']['total']);
    }

    private function createProduct(string $sku, string $name): void
    {
        $this->products->saveOrFail($this->products->newEntity([
            'sku' => $sku,
            'name' => $name,
            'slug' => strtolower($sku),
            'category_id' => 1,
            'brand_id' => 1,
            'price' => '10.00',
        ]));
    }

    private function insertProductWithoutBumpingVersion(string $sku, string $name): void
    {
        $this->products->getConnection()->execute(
            'INSERT INTO products (sku, name, slug, category_id, brand_id, price) VALUES (:sku, :name, :slug, 1, 1, 10)',
            ['sku' => $sku, 'name' => $name, 'slug' => strtolower($sku)],
        );
    }
}
