-- Low-stock report benchmark. Same SQL shape the API generates.
-- Run: docker compose exec -T postgres psql -U catalog_rx -d catalog_rx < benchmarks/reports.sql

VACUUM ANALYZE products;

\echo '=== R. Low-stock report by category ==='
EXPLAIN (ANALYZE, BUFFERS)
SELECT c.id, c.name, count(*) AS products, sum(p.minimum_stock - p.stock) AS missing_units
FROM products p
         JOIN categories c ON c.id = p.category_id
WHERE p.active AND p.stock < p.minimum_stock
GROUP BY c.id, c.name
ORDER BY missing_units DESC, c.name;
