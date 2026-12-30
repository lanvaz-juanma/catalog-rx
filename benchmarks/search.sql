-- Run: docker compose exec -T postgres psql -U postgres -d catalog_rx < benchmarks/search.sql

VACUUM ANALYZE products;

\echo '=== A. Text search: q=drill, first page ==='
EXPLAIN (ANALYZE, BUFFERS)
SELECT p.*, c.*, b.*
FROM products p
         JOIN categories c ON c.id = p.category_id
         JOIN brands b ON b.id = p.brand_id
WHERE p.active AND p.name ILIKE '%drill%'
ORDER BY p.name LIMIT 20 OFFSET 0;

\echo '=== B. Category filter: category_id=3, first page ==='
EXPLAIN (ANALYZE, BUFFERS)
SELECT p.*, c.*, b.*
FROM products p
         JOIN categories c ON c.id = p.category_id
         JOIN brands b ON b.id = p.brand_id
WHERE p.active AND p.category_id = 3
ORDER BY p.name LIMIT 20 OFFSET 0;

\echo '=== C. Category filter, deep page (page 150) ==='
EXPLAIN (ANALYZE, BUFFERS)
SELECT p.*, c.*, b.*
FROM products p
         JOIN categories c ON c.id = p.category_id
         JOIN brands b ON b.id = p.brand_id
WHERE p.active AND p.category_id = 3
ORDER BY p.name LIMIT 20 OFFSET 2980;

\echo '=== D. Pagination count: category_id=3 ==='
EXPLAIN (ANALYZE, BUFFERS)
SELECT count(*)
FROM products p
         JOIN categories c ON c.id = p.category_id
         JOIN brands b ON b.id = p.brand_id
WHERE p.active AND p.category_id = 3;

\echo '=== E. Selective text search: q=12345 ==='
EXPLAIN (ANALYZE, BUFFERS)
SELECT p.*, c.*, b.*
FROM products p
         JOIN categories c ON c.id = p.category_id
         JOIN brands b ON b.id = p.brand_id
WHERE p.active AND p.name ILIKE '%12345%'
ORDER BY p.name LIMIT 20 OFFSET 0;
