<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\Database\Expression\IdentifierExpression;
use Cake\Database\Expression\QueryExpression;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

/**
 * Products Model
 *
 * @property \App\Model\Table\CategoriesTable&\Cake\ORM\Association\BelongsTo $Categories
 * @property \App\Model\Table\BrandsTable&\Cake\ORM\Association\BelongsTo $Brands
 *
 * @method \App\Model\Entity\Product newEmptyEntity()
 * @method \App\Model\Entity\Product newEntity(array $data, array $options = [])
 * @method array<\App\Model\Entity\Product> newEntities(array $data, array $options = [])
 * @method \App\Model\Entity\Product get(mixed $primaryKey, array|string $finder = 'all', \Psr\SimpleCache\CacheInterface|string|null $cache = null, \Closure|string|null $cacheKey = null, mixed ...$args)
 * @method \App\Model\Entity\Product findOrCreate($search, ?callable $callback = null, array $options = [])
 * @method \App\Model\Entity\Product patchEntity(\Cake\Datasource\EntityInterface $entity, array $data, array $options = [])
 * @method array<\App\Model\Entity\Product> patchEntities(iterable $entities, array $data, array $options = [])
 * @method \App\Model\Entity\Product|false save(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method \App\Model\Entity\Product saveOrFail(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method iterable<\App\Model\Entity\Product>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Product>|false saveMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\Product>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Product> saveManyOrFail(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\Product>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Product>|false deleteMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\Product>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Product> deleteManyOrFail(iterable $entities, array $options = [])
 *
 * @mixin \Cake\ORM\Behavior\TimestampBehavior
 */
class ProductsTable extends Table
{
    /**
     * Initialize method
     *
     * @param array<string, mixed> $config The configuration for the Table.
     * @return void
     */
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('products');
        $this->setDisplayField('name');
        $this->setPrimaryKey('id');
        $this->addBehavior('Timestamp');
        $this->addBehavior('CatalogVersion');
        $this->belongsTo('Categories', ['foreignKey' => 'category_id', 'joinType' => 'INNER',]);
        $this->belongsTo('Brands', ['foreignKey' => 'brand_id', 'joinType' => 'INNER',]);
    }

    /**
     * Default validation rules.
     * @param \Cake\Validation\Validator $validator
     * @return \Cake\Validation\Validator
     */
    public function validationDefault(Validator $validator): Validator
    {
        $validator->scalar('sku')->maxLength('sku', 40)
            ->requirePresence('sku', 'create')->notEmptyString('sku');

        $validator->scalar('name')->maxLength('name', 120)
            ->requirePresence('name', 'create')->notEmptyString('name');

        $validator->scalar('slug')->maxLength('slug', 150)
            ->requirePresence('slug', 'create')->notEmptyString('slug');

        $validator->scalar('description')->allowEmptyString('description');

        $validator->integer('category_id')
            ->requirePresence('category_id', 'create')->notEmptyString('category_id');

        $validator->integer('brand_id')
            ->requirePresence('brand_id', 'create')->notEmptyString('brand_id');

        $validator->decimal('price')->greaterThanOrEqual('price', 0)
            ->requirePresence('price', 'create')->notEmptyString('price');

        $validator->nonNegativeInteger('stock')->notEmptyString('stock');

        $validator->nonNegativeInteger('minimum_stock')->notEmptyString('minimum_stock');

        $validator->boolean('active')->notEmptyString('active');


        return $validator;
    }

    /**
     * Returns a rules checker object that will be used for validating
     * application integrity.
     * @param \Cake\ORM\RulesChecker $rules The rules object to be modified.
     * @return \Cake\ORM\RulesChecker
     */
    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->isUnique(['sku']), ['errorField' => 'sku']);
        $rules->add($rules->isUnique(['slug']), ['errorField' => 'slug']);
        $rules->add($rules->existsIn(['category_id'], 'Categories'), ['errorField' => 'category_id']);
        $rules->add($rules->existsIn(['brand_id'], 'Brands'), ['errorField' => 'brand_id']);

        return $rules;
    }

    public function findSearch(
        SelectQuery $query,
        ?string     $term = null,
        ?int        $categoryId = null,
        ?int        $brandId = null,
        ?string     $minPrice = null,
        ?string     $maxPrice = null,):
    SelectQuery
    {
        $query
            ->contain(['Categories', 'Brands'])
            ->where(['Products.active' => true]);

        if ($term !== null && $term !== '') {
            $query->where(['Products.name ILIKE' => '%' . $this->escapeLike($term) . '%']);
        }
        if ($categoryId !== null) {
            $query->where(['Products.category_id' => $categoryId]);
        }
        if ($brandId !== null) {
            $query->where(['Products.category_id' => $brandId]);
        }
        if ($minPrice !== null) {
            $query->where(['Products.category_id' => $minPrice]);
        }
        if ($maxPrice !== null) {
            $query->where(['Products.category_id' => $maxPrice]);
        }

        return $query;
    }

    private function escapeLike(string $value): string
    {
        return addcslashes($value, '\\%_');
    }

    /**
     * Active products below their minimum stock, summarized per category.
     */
    public function findLowStockByCategory(SelectQuery $query): SelectQuery
    {
        $missingUnits = $query->expr('Products.minimum_stock - Products.stock');

        return $query
            ->select([
                'category_id' => 'Categories.id',
                'category_name' => 'Categories.name',
                'products' => $query->func()->count('*'),
                'missing_units' => $query->func()->sum($missingUnits),
            ])
            ->innerJoinWith('Categories')
            ->where(['Products.active' => true])
            ->where(fn (QueryExpression $exp) => $exp->lt(
                'Products.stock',
                new IdentifierExpression('Products.minimum_stock'),
            ))
            ->groupBy(['Categories.id', 'Categories.name'])
            ->orderBy(['missing_units' => 'DESC', 'Categories.name' => 'ASC'])
            ->disableHydration();
    }

}
