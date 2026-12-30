<?php
declare(strict_types=1);

use Migrations\BaseMigration;

class AddSearchIndexes extends BaseMigration
{
    public function up(): void
    {
        $this->execute('CREATE EXTENSION IF NOT EXISTS pg_trgm');

        // Scenarios B, C, D: filter by category, ordered by name.
        $this->execute('CREATE INDEX idx_products_active_category_name ON products (category_id, name) WHERE active');

        // Same shape for brand filters.
        $this->execute('CREATE INDEX idx_products_active_brand_name ON products (brand_id, name) WHERE active');

        // Scenarios A, E: ILIKE '%term%' on name.
        $this->execute('CREATE INDEX idx_products_active_name_trgm ON products USING gin (name gin_trgm_ops) WHERE active');
    }

    public function down(): void
    {
        $this->execute('DROP INDEX idx_products_active_name_trgm');
        $this->execute('DROP INDEX idx_products_active_brand_name');
        $this->execute('DROP INDEX idx_products_active_category_name');
        $this->execute('DROP EXTENSION IF EXISTS pg_trgm');
    }
}
