<?php
declare(strict_types=1);

namespace App\Test\Fixture;

use Cake\TestSuite\Fixture\TestFixture;

/**
 * BrandsFixture
 */
class BrandsFixture extends TestFixture
{
    public function init(): void
    {
        $this->records = [
            ['id' => 1, 'name' => 'Acme', 'slug' => 'Acme'],
            ['id' => 2, 'name' => 'Bosch', 'slug' => 'bosch'],
        ];
        parent::init();
    }
}
