**Español** · [English](README.md)

# catalog-rx

API REST para un catálogo de productos legado, creada para demostrar **cómo detectar y optimizar consultas lentas con
evidencia**: primero se mide la versión inicial sin optimizar (*naive*) y luego cada mejora se justifica con
`EXPLAIN ANALYZE` y métricas reales.

> ~ En desarrollo (W.I.P.). Ver la hoja de ruta más abajo ~

## Stack tecnológico

PHP 8.5 · CakePHP 5 · PostgreSQL 18 · Redis · Docker Compose · PHPUnit

## Principios

- **Medir antes de optimizar.** Ningún índice o caché se agrega sin una medición de antes y después.
- **KISS.** Las clases `Table` de CakePHP funcionan como repositorio; los servicios se usan solo donde hay lógica de
  caso de uso (búsqueda + caché, reportes).
- **Integridad en dos capas.** Las validaciones y reglas de aplicación devuelven errores claros; las restricciones
  (*constraints*) de la base de datos son la última línea de defensa.

## Primeros pasos

    cp .env.example .env        # PowerShell: Copy-Item .env.example .env
    # editar .env y configurar DB_PASSWORD
    docker compose build
    docker compose run --rm api composer install
    docker compose up -d
    docker compose exec api bin/cake migrations migrate
    docker compose exec api vendor/bin/phpunit

### Caché de búsqueda

Caché read-through en Redis dentro de `ProductSearchService`. Las claves incluyen una versión del catálogo que se
incrementa dentro de la misma transacción que cualquier cambio en el catálogo, así que una escritura que hace rollback
nunca invalida el caché y no hace falta borrar nada a mano.

Medido con `bin/cake benchmark_search` (proceso en caliente, `q=drill`, 3.ª corrida):

|                                                 | Tiempo   |
|-------------------------------------------------|----------|
| Sin caché (Postgres con índices, mediana de 10) | 79.88 ms |
| Con caché (Redis, mediana de 100)               | 0.96 ms  |

Cada respuesta de la API incluye además el header `Server-Timing: search;dur=…`.

### Reporte de stock bajo

`GET /api/reports/low-stock` agrupa por categoría los productos activos por debajo de su stock mínimo, con el mismo
caché que la búsqueda.
Planes: [`benchmarks/reports.sql`](benchmarks/reports.sql). Costo de escritura: [
`benchmarks/stock-updates.sql`](benchmarks/stock-updates.sql).

Un índice parcial de cobertura resuelve el reporte con un index-only scan:
`(category_id) INCLUDE (stock, minimum_stock) WHERE active AND stock < minimum_stock`

|                                 | Sin índice              | Con índice                |
|---------------------------------|-------------------------|---------------------------|
| Consulta del reporte            | 19,9 ms · 3.954 buffers | 3,95 ms · 37 buffers      |
| 10.000 actualizaciones de stock | 44,3 ms · 0,7 MB de WAL | 379,7 ms · 10,0 MB de WAL |
| Actualizaciones HOT             | 10.000 / 10.000         | 0 / 10.000                |

**Trade-off, medido:** indexar `stock` desactiva los HOT updates, así que cada cambio de stock escribe en todos los
índices de `products`. El índice solo conviene si el reporte se recalcula más de una vez cada ~470 cambios de stock. Acá
se mantiene para priorizar la latencia del reporte; en un catálogo con muchas escrituras, lo correcto sería eliminarlo.

## Hoja de ruta (Roadmap)

- [x] Esquema del catálogo con restricciones (FKs, CHECKs, SKU/slug únicos)
- [x] Modelos con validaciones, reglas de aplicación y tests
- [x] Comando de *seed* (~200k productos)
- [x] Endpoint de búsqueda sin optimizar (*naive*), medido
- [x] Índices con comparativa de `EXPLAIN ANALYZE` (antes y después)
- [x] Servicio de búsqueda con caché en Redis
- [x] Reportes de stock
