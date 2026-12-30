<?php
declare(strict_types=1);

namespace App\Test\TestCase\Model\Table;

use App\Model\Behavior\CatalogVersionBehavior;
use App\Model\Table\ProductsTable;
use Cake\TestSuite\TestCase;

/**
 * App\Model\Table\ProductsTable Test Case
 */
class ProductsTableTest extends TestCase
{
    protected array $fixtures = ['app.Categories', 'app.Brands', 'app.Products'];

    protected ProductsTable $Products;

    protected function setUp(): void
    {
        parent::setUp();
        $products = $this->getTableLocator()->get('Products');
        assert($products instanceof ProductsTable);
        $this->Products = $products;
    }

    public function testSavesValidProduct(): void
    {
        $product = $this->Products->newEntity($this->validData());
        $this->assertNotFalse($this->Products->save($product));
        $this->assertNotNull($product->id);
    }

    public function testRejectsNegativePrice(): void
    {
        $product = $this->Products->newEntity($this->validData(['price' => '-5']));
        $this->assertArrayHasKey('price', $product->getErrors());
    }

    public function testRejectsUnknownCategory(): void
    {
        $product = $this->Products->newEntity($this->validData(['category_id' => 999999]));
        $this->assertFalse($this->Products->save($product));
        $this->assertArrayHasKey('_existsIn', $product->getError('category_id'));
    }

    public function testRejectsUnknownBrand(): void
    {
        $product = $this->Products->newEntity($this->validData(['brand_id' => 999999]));
        $this->assertFalse($this->Products->save($product));
        $this->assertArrayHasKey('_existsIn', $product->getError('brand_id'));
    }

    public function testRejectsDuplicateSku(): void
    {
        $this->Products->saveOrFail($this->Products->newEntity($this->validData()));
        $duplicate = $this->Products->newEntity($this->validData(['slug' => 'otro-slug']));

        $this->assertFalse($this->Products->save($duplicate));
        $this->assertArrayHasKey('_isUnique', $duplicate->getError('sku'));
    }

    private function validData(array $overrides = []): array
    {
        return $overrides + [
                'sku' => 'SKU-001',
                'name' => 'Martillo',
                'slug' => 'martillo',
                'category_id' => 1,
                'brand_id' => 1,
                'price' => '1500.00',
            ];
    }

    public function testSavingBumpsCatalogVersion(): void
    {
        $before = $this->catalogVersion();

        $this->Products->saveOrFail($this->Products->newEntity($this->validData()));

        $this->assertSame($before + 1, $this->catalogVersion());
    }

    public function testRolledBackSaveDoesNotBumpCatalogVersion(): void
    {
        $this->Products->saveOrFail($this->Products->newEntity($this->validData()));
        $before = $this->catalogVersion();

        $this->Products->getConnection()->transactional(function (): bool {
            $data = $this->validData(['sku' => 'SKU-002', 'slug' => 'otro-martillo']);
            $this->Products->saveOrFail($this->Products->newEntity($data));

            return false; // returning false rolls the whole transaction back
        });

        $this->assertGreaterThan(0, $before);
        $this->assertSame($before, $this->catalogVersion());
    }

    private function catalogVersion(): int
    {
        return (int)$this->Products->getConnection()
            ->execute(CatalogVersionBehavior::READ_SQL)
            ->fetchColumn(0);
    }

}
