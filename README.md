**English** · [Español](README.es.md)

# catalog-rx

REST API for a legacy product catalog, built to show **how to find and fix slow queries with evidence**: first the naive
version is measured, then every optimization is justified with `EXPLAIN ANALYZE` and real numbers.

> ~ W.I.P. See the roadmap below ~

## Stack

PHP 8.5 · CakePHP 5 · PostgreSQL 18 · Redis · Docker Compose · PHPUnit

## Principles

- **Measure before optimizing.** No index or cache without a before/after measurement.
- **KISS.** CakePHP's Table classes are the repository; services only where there is use-case logic (search + caching,
  reports).
- **Integrity in two layers.** Validation and application rules return clear errors; database constraints are the last
  line of defense.

## Getting started

    cp .env.example .env        # PowerShell: Copy-Item .env.example .env
    # edit .env and set DB_PASSWORD
    docker compose build
    docker compose run --rm api composer install
    docker compose up -d
    docker compose exec api bin/cake migrations migrate
    docker compose exec api vendor/bin/phpunit

### Search cache

Read-through Redis cache in `ProductSearchService`. Keys include a catalog version that is bumped inside the same
transaction as any catalog change, so a rolled-back write never invalidates the cache and nothing is deleted by hand.

Measured with `bin/cake benchmark_search` (warm process, `q=drill`, 3rd run):

|                                  | Time     |
|----------------------------------|----------|
| Cache miss (indexed Postgres)    | 79.88 ms |
| Cache hit (Redis, median of 100) | 0.96 ms  |

Each API response also carries a `Server-Timing: search;dur=…` header.

### Low-stock report

`GET /api/reports/low-stock` aggregates active products below their minimum stock per category, cached like search.
Plans: [`benchmarks/reports.sql`](benchmarks/reports.sql). Write cost: [
`benchmarks/stock-updates.sql`](benchmarks/stock-updates.sql).

A partial covering index serves the report with an index-only scan:
`(category_id) INCLUDE (stock, minimum_stock) WHERE active AND stock < minimum_stock`

|                      | Without index           | With index             |
|----------------------|-------------------------|------------------------|
| Report query         | 19.9 ms · 3,954 buffers | 3.95 ms · 37 buffers   |
| 10,000 stock updates | 44.3 ms · 0.7 MB WAL    | 379.7 ms · 10.0 MB WAL |
| HOT updates          | 10,000 / 10,000         | 0 / 10,000             |

**Trade-off, measured:** indexing `stock` disables HOT updates, so every stock change writes to all indexes of
`products`. The index pays off only if the report is recomputed more than about once every ~470 stock changes. It is
kept here to favor report latency; on a write-heavy catalog, dropping it would be the right call.

## Roadmap

- [x] Catalog schema with constraints (FKs, CHECKs, unique SKU/slug)
- [x] Models with validation, application rules and tests
- [x] Seed command (~200k products)
- [x] Naive search endpoint, measured
- [x] Indexes with before/after `EXPLAIN ANALYZE`
- [x] Search service with Redis cache
- [x] Stock reports
