<?php

declare (strict_types=1);

namespace App\Command;

use App\Model\Behavior\CatalogVersionBehavior;
use Cake\Command\Command;
use Cake\Console\Arguments;
use Cake\Console\ConsoleIo;
use Cake\Console\ConsoleOptionParser;
use Cake\Core\Configure;
use Cake\Database\Connection;
use Cake\Datasource\ConnectionManager;

class SeedCatalogCommand extends Command
{
    private const SEED = 0.42;


    private const CATEGORIES_SQL = <<<'SQL'
        INSERT INTO categories (name, slug)
        SELECT 'Category ' || g, 'category-' || g
        FROM generate_series(1, :count) AS g
        SQL;

    private const BRANDS_SQL = <<<'SQL'
        INSERT INTO brands (name, slug)
        SELECT 'Brand ' || g, 'brand-' || g
        FROM generate_series(1, :count) AS g
        SQL;

    private const PRODUCTS_SQL = <<<'SQL'
        INSERT INTO products (sku, name, slug, description, category_id, brand_id, price, stock, minimum_stock, active)
        SELECT
            'SKU-' || lpad(g::text, 7, '0'),
            (ARRAY['Hammer', 'Drill', 'Wrench', 'Saw', 'Pliers', 'Screwdiver', 'Sander', 'Grinder'])[1 + floor(random() * 8)::int] || ' ' || g,
            'product-' || g,
            'Description for product ' || g,
            1 + floor(random() * (SELECT max(id) FROM categories))::int,
              1 + floor(random() * (SELECT max(id) FROM brands))::int,
            round((1 + random() * 9999)::numeric, 2),
            floor(random() * 500)::int,
            floor(random() * 50)::int,
            random() > 0.1
        FROM generate_series(1, :count) AS g
        SQL;

    public static function getDescription(): string
    {
        return 'Fills the catalog with reproducible fake data (dev only).';
    }

    protected function buildOptionParser(ConsoleOptionParser $parser): ConsoleOptionParser
    {
        return $parser
            ->setDescription(static::getDescription())
            ->addOption('products', ['default' => '200000', 'help' => 'Number of products to generate'])
            ->addOption('categories', ['default' => '50', 'help' => 'Number of categories to generate'])
            ->addOption('brands', ['default' => '100', 'help' => 'Number of brands to generate']);
    }


    /**
     * @throws \Exception
     */
    public function execute(Arguments $args, ConsoleIo $io): int
    {
        if (!Configure::read('debug')) {
            $io->error('Seeding wipes the catalog, so it only runs with debug enabled.');

            return static::CODE_ERROR;
        }

        $products = (int)$args->getOption('products');
        $categories = (int)$args->getOption('categories');
        $brands = (int)$args->getOption('brands');

        $connection = ConnectionManager::get('default');
        assert($connection instanceof Connection);

        $start = microtime(true);

        $connection->transactional(function (Connection $db) use ($products, $categories, $brands): void {
            $db->execute('SELECT setseed(' . self::SEED . ')');
            $db->execute('TRUNCATE products, brands, categories RESTART IDENTITY');
            $db->execute(self::CATEGORIES_SQL, ['count' => $categories], ['count' => 'integer']);
            $db->execute(self::BRANDS_SQL, ['count' => $brands], ['count' => 'integer']);
            $db->execute(self::PRODUCTS_SQL, ['count' => $products], ['count' => 'integer']);
            $db->execute(CatalogVersionBehavior::BUMP_SQL);
        });

        $connection->execute('ANALYZE categories, brands, products');

        $io->success(sprintf(
            'Seeded %d products, %d categories and %d brands in %.1fs.',
            $products,
            $categories,
            $brands,
            microtime(true) - $start,
        ));

        return static::CODE_SUCCESS;
    }
}
