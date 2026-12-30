<?php
declare(strict_types=1);

use Migrations\BaseMigration;

class AddLowStockIndex extends BaseMigration
{
    public function up(): void
    {
        // Low-stock report: only rows below their minimum stock are indexed.
        $this->execute(<<<'SQL'
        CREATE INDEX idx_products_low_stock
        ON products (category_id) INCLUDE (stock, minimum_stock)
        WHERE active AND stock < minimum_stock
        SQL
        );
    }

    public function down(): void
    {
        $this->execute('DROP INDEX idx_products_low_stock');
    }
}
