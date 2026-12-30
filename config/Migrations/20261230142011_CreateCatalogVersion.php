<?php
declare(strict_types=1);

use Migrations\BaseMigration;

class CreateCatalogVersion extends BaseMigration
{
    public function up(): void
    {
        $this->execute(<<<'SQL'
        CREATE TABLE catalog_version (
            id SMALLINT PRIMARY KEY DEFAULT 1 CHECK (id = 1),
            version BIGINT NOT NULL DEFAULT 1
        )
        SQL);
        $this->execute('INSERT INTO catalog_version DEFAULT VALUES');
    }

    public function down(): void
    {
        $this->execute('DROP TABLE catalog_version');
    }
}
