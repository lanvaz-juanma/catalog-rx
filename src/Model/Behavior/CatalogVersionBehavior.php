<?php
declare(strict_types=1);

namespace App\Model\Behavior;

use ArrayObject;
use Cake\Datasource\EntityInterface;
use Cake\Event\EventInterface;
use Cake\ORM\Behavior;

class CatalogVersionBehavior extends Behavior
{

    public const BUMP_SQL = <<<'SQL'
    INSERT INTO catalog_version (id, version) VALUES (1, 1)
    ON CONFLICT (id) DO UPDATE SET version = catalog_version.version + 1
    SQL;
    
    public const READ_SQL = 'SELECT COALESCE(MAX(version), 0) FROM catalog_version';

    public function afterSave(EventInterface $event, EntityInterface $entity, ArrayObject $options): void
    {
        $this->bump();
    }

    public function afterDelete(EventInterface $event, EntityInterface $entity, ArrayObject $options): void
    {
        $this->bump();
    }

    private function bump(): void
    {
        $this->table()->getConnection()->execute(self::BUMP_SQL);
    }
}
