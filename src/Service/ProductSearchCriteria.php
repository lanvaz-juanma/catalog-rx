<?php
declare(strict_types=1);

namespace App\Service;

final readonly class ProductSearchCriteria
{
    public const MAX_LIMIT = 100;

    public int $page;
    public int $limit;

    public function __construct(
        public ?string $term = null,
        public ?int    $categoryId = null,
        public ?int    $brandId = null,
        public ?string $minPrice = null,
        public ?string $maxPrice = null,
        int            $page = 1,
        int            $limit = 20,
    )
    {
        $this->page = max(1, $page);
        $this->limit = min(max(1, $limit), self::MAX_LIMIT);
    }

    public function cacheKey(): string
    {
        return hash('xxh128', serialize(get_object_vars($this)));
    }

}
