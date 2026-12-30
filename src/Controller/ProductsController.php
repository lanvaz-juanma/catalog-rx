<?php
declare(strict_types=1);

namespace App\Controller;
use App\Service\ProductSearchCriteria;
use App\Service\ProductSearchService;

class ProductsController extends AppController
{
    public function index(ProductSearchService $search): void
    {

        $criteria = new ProductSearchCriteria(
            term: $this->queryString('q'),
            categoryId: $this->queryInt('category_id'),
            brandId: $this->queryInt('brand_id'),
            minPrice: $this->queryNumeric('min_price'),
            maxPrice: $this->queryNumeric('max_price'),
            page: $this->queryInt('page') ?? 1,
            limit: $this->queryInt('limit') ?? 20,
        );

        $start = hrtime(true);
        $result = $search->search($criteria);
        $elapsedMs = (hrtime(true) - $start) / 1e6;

        $this->set($result);
        $this->response = $this->response->withHeader('Server-Timing', sprintf('search;dur=%.2f', $elapsedMs));
        $this->viewBuilder()
            ->setClassName('Json')
            ->setOption('serialize', ['data', 'meta']);
    }

    private function queryString(string $key): ?string
    {
        $value = $this->request->getQuery($key);
        return is_string($value) ? trim($value) : null;
    }

    private function queryInt(string $key): ?int
    {
        $value = $this->queryString($key);
        return $value !== null && ctype_digit($value) ? (int)$value : null;
    }

    private function queryNumeric(string $key): ?string
    {
        $value = $this->queryString($key);
        return is_numeric($value) ? $value : null;
    }

}
