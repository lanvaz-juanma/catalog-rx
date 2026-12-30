-- Write cost of stock updates, with the same indexes products has right now.
-- Works on a copy with free space per page (fillfactor 90) so HOT updates are possible,
-- and rolls everything back, so nothing is left behind.
-- Run: docker compose exec -T postgres psql -U catalog_rx -d catalog_rx < benchmarks/stock-updates.sql

BEGIN;

CREATE TABLE bench_products (LIKE products INCLUDING ALL) WITH (fillfactor = 90);
INSERT INTO bench_products SELECT * FROM products;
ANALYZE bench_products;

\echo '=== U. Stock update on 10,000 products spread across the table ==='
EXPLAIN (ANALYZE, BUFFERS, WAL)
UPDATE bench_products SET stock = stock + 1 WHERE id % 20 = 0;

\echo '=== HOT updates (out of 10,000) ==='
SELECT pg_stat_get_xact_tuples_hot_updated('bench_products'::regclass) AS hot_updates;

ROLLBACK;
