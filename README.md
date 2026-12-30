**English** · [Español](README.es.md)

# catalog-rx

REST API for a legacy product catalog (200,000 products), built to show **how to find and fix slow queries with
evidence**. The naive version was measured first; every index and cache that followed is backed by a before/after
measurement that you can reproduce from this repository.

## Stack

PHP 8.5 · CakePHP 5 · PostgreSQL 18 · Redis · Docker Compose · PHPUnit

## Principles

- **Measure before optimizing.** No index or cache without a before/after measurement saved in `benchmarks/results/`.
- **KISS.** CakePHP's Table classes are the repository; a service exists only where there is use-case logic
  (search with caching, reports).
- **Integrity in two layers.** Validation and application rules return clear errors; database constraints are the last
  line of defense.
- **Trade-offs are written down.** Where an optimization has a cost, the cost is measured too.

## Getting started

Requirements: Git and Docker. Commands are for Git Bash (or any POSIX shell).

    cp .env.example .env                                  # then set DB_PASSWORD
    docker compose build
    docker compose run --rm api composer install
    docker compose up -d
    docker compose exec api bin/cake migrations migrate
    docker compose exec api bin/cake seed_catalog         # 50 categories, 100 brands, 200k products (~30 s)
    docker compose exec api vendor/bin/phpunit

The API listens on http://127.0.0.1:8765. Tests run against their own database (`catalog_rx_test`) and refuse to start
if it is the development one.

## API

### `GET /api/products`

Searches active products, ordered by name.

| Parameter     | Type    | Description                              |
|---------------|---------|------------------------------------------|
| `q`           | string  | Case-insensitive match on the name       |
| `category_id` | integer | Filter by category                       |
| `brand_id`    | integer | Filter by brand                          |
| `min_price`   | number  | Minimum price (inclusive)                |
| `max_price`   | number  | Maximum price (inclusive)                |
| `page`        | integer | Page number, default 1                   |
| `limit`       | integer | Page size, default 20, maximum 100       |

    curl "http://127.0.0.1:8765/api/products?q=drill&limit=2"

Response: `{"data": [...], "meta": {"page": 1, "per_page": 2, "total": …, "pages": …}}`. A `Server-Timing` header
reports the time spent in the search service.

### `GET /api/reports/low-stock`

Active products below their minimum stock, aggregated per category.

Response: `{"data": [{"category_id": 1, "category_name": "…", "products": …, "missing_units": …}, ...]}`

## Project layout

    config/Migrations/     Schema, indexes and catalog version table (plain SQL)
    src/Model/Table/       Tables: queries (finders), validation and application rules
    src/Model/Behavior/    CatalogVersionBehavior: bumps the catalog version inside each save transaction
    src/Service/           Use cases: product search and stock report, both cached through CatalogCache
    src/Controller/        Thin controllers: read the request, call a service, return JSON
    src/Command/           seed_catalog and benchmark_cache
    benchmarks/            SQL benchmark scripts and their saved results

## Performance

All numbers come from the files in [`benchmarks/results/`](benchmarks/results). Times are the third run of each query,
with data already in memory; buffers are 8 KB pages read.

### Search indexes

Before: sequential scan over ~3,950 pages for every query. After: partial indexes on `(category_id, name)` and
`(brand_id, name)`, plus a trigram GIN index on `name`, all `WHERE active`.

| Scenario                          | Before  | After   |
|-----------------------------------|---------|---------|
| A. Common text, `q=drill`         | 78.0 ms | 51.2 ms |
| B. Category, page 1               | 21.8 ms | 0.42 ms |
| C. Category, page 150             | 22.4 ms | 11.8 ms |
| D. Total count for pagination     | 18.4 ms | 4.2 ms  |
| E. Selective text, `q=12345`      | 55.1 ms | 0.47 ms |

A common term matches many rows, so the index cannot skip much work (A). Deep pages still pay for `OFFSET`, which reads
and discards every previous row (C).

### Cache

Read-through Redis cache for search and the low-stock report. Keys include a catalog version that is bumped inside the
same transaction as any catalog change, so a rolled-back write never invalidates the cache and nothing is deleted by
hand. Measured with `bin/cake benchmark_cache` inside the container:

|                       | Miss (median of 10) | Hit (median of 100) |
|-----------------------|---------------------|---------------------|
| Search, `q=drill`     | 79.88 ms            | 1.01 ms             |
| Low-stock report      | 23.59 ms            | 0.74 ms             |

### Low-stock index and its write cost

A partial covering index serves the report with an index-only scan:
`(category_id) INCLUDE (stock, minimum_stock) WHERE active AND stock < minimum_stock`

|                      | Without index           | With index             |
|----------------------|-------------------------|------------------------|
| Report query         | 19.9 ms · 3,954 buffers | 3.95 ms · 37 buffers   |
| 10,000 stock updates | 44.3 ms · 0.7 MB WAL    | 379.7 ms · 10.0 MB WAL |
| HOT updates          | 10,000 / 10,000         | 0 / 10,000             |

**Trade-off:** indexing `stock` disables HOT updates, so every stock change writes to all indexes of `products`. The
index pays off only while there are fewer than ~470 stock changes per report. It is kept here to favor report latency;
on a write-heavy catalog, dropping it would be the right call.

### Reproducing the measurements

    docker compose exec -T postgres psql -U catalog_rx -d catalog_rx < benchmarks/search.sql
    docker compose exec -T postgres psql -U catalog_rx -d catalog_rx < benchmarks/reports.sql
    docker compose exec -T postgres psql -U catalog_rx -d catalog_rx < benchmarks/stock-updates.sql
    docker compose exec api bin/cake benchmark_cache

The seed uses a fixed random seed, so every machine gets the same data. `stock-updates.sql` runs inside a transaction
that is rolled back.

## Known limitations

- **Offset pagination.** Deep pages get slower. Keyset pagination would fix it but changes the API contract.
- **Global cache version.** Any catalog change invalidates every cached search; the hit rate is not measured yet.
- **Environment.** On Windows with a bind mount, each HTTP request carries 3 to 5 s of file-system overhead, so cache
  timings are measured inside the container instead of over HTTP.

## Roadmap

- [x] Catalog schema with constraints (FKs, CHECKs, unique SKU/slug)
- [x] Models with validation, application rules and tests
- [x] Seed command (200k products)
- [x] Naive search endpoint, measured
- [x] Indexes with before/after `EXPLAIN ANALYZE`
- [x] Search service with Redis cache
- [x] Low-stock report with measured index trade-off
- [ ] Product detail endpoint, measured without cache
- [ ] JSON errors (400/404) and HTTP integration tests
- [ ] Cache hit rate
- [ ] CI with GitHub Actions (PostgreSQL + Redis)
