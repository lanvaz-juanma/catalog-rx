<?php
declare(strict_types=1);

namespace App\Controller;
class ProductsController extends AppController
{
    public function index(): void
    {
        $query = $this->Products->find(
            'search',
            term: $this->queryString('q'),
            categoryId: $this->queryInt('category_id'),
            brandId: $this->queryInt('brand_id'),
            minPrice: $this->queryNumeric('min_price'),
            maxPrice: $this->queryNumeric('max_price'),
        );

        $products = $this->paginate($query,
            [
                'limit' => 20,
                'maxLimit' => 100,
                'order' => ['name' => 'asc']
            ]);

        $this->set([
            'data' => $products->items(),
            'meta' => [
                'page' => $products->currentPage(),
                'per_page' => $products->perPage(),
                'total' => $products->totalCount(),
                'pages' => $products->pageCount(),
            ],
        ]);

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
