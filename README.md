**English** · [Español](README.es.md)

# catalog-rx

REST API for a legacy product catalog, built to show **how to find and fix slow queries with evidence**: first the naive version is measured, then every optimization is justified with `EXPLAIN ANALYZE` and real numbers.

>  ~ W.I.P. See the roadmap below ~

## Stack
PHP 8.5 · CakePHP 5 · PostgreSQL 18 · Redis · Docker Compose · PHPUnit

## Principles
- **Measure before optimizing.** No index or cache without a before/after measurement.
- **KISS.** CakePHP's Table classes are the repository; services only where there is use-case logic (search + caching, reports).
- **Integrity in two layers.** Validation and application rules return clear errors; database constraints are the last line of defense.

## Getting started
    cp .env.example .env        # PowerShell: Copy-Item .env.example .env
    # edit .env and set DB_PASSWORD
    docker compose build
    docker compose run --rm api composer install
    docker compose up -d
    docker compose exec api bin/cake migrations migrate
    docker compose exec api vendor/bin/phpunit

### Search cache

Read-through Redis cache in `ProductSearchService`. Keys include a catalog version that is bumped inside the same transaction as any catalog change, so a rolled-back write never invalidates the cache and nothing is deleted by hand.

Measured with `bin/cake benchmark_search` (warm process, `q=drill`, 3rd run):

| | Time |
|---|---|
| Cache miss (indexed Postgres) | 79.88 ms |
| Cache hit (Redis, median of 100) | 0.96 ms |

Each API response also carries a `Server-Timing: search;dur=…` header.

## Roadmap
- [x] Catalog schema with constraints (FKs, CHECKs, unique SKU/slug)
- [x] Models with validation, application rules and tests
- [x] Seed command (~200k products)
- [x] Naive search endpoint, measured
- [x] Indexes with before/after `EXPLAIN ANALYZE`
- [x] Search service with Redis cache
- [ ] Stock reports
