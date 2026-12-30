**Español** · [English](README.md)

# catalog-rx

API REST para un catálogo de productos legado (200.000 productos), creada para mostrar **cómo detectar y optimizar
consultas lentas con evidencia**. Primero se midió la versión inicial sin optimizar; cada índice y caché que vino
después tiene una medición de antes y después que se puede reproducir desde este repositorio.

## Stack tecnológico

PHP 8.5 · CakePHP 5 · PostgreSQL 18 · Redis · Docker Compose · PHPUnit

## Principios

- **Medir antes de optimizar.** Ningún índice o caché sin una medición de antes y después guardada en
  `benchmarks/results/`.
- **KISS.** Las clases `Table` de CakePHP funcionan como repositorio; un servicio existe solo donde hay lógica de caso
  de uso (búsqueda con caché, reportes).
- **Integridad en dos capas.** Las validaciones y reglas de aplicación devuelven errores claros; las restricciones
  (*constraints*) de la base de datos son la última línea de defensa.
- **Los trade-offs quedan escritos.** Si una optimización tiene un costo, ese costo también se mide.

## Primeros pasos

Requisitos: Git y Docker. Los comandos son para Git Bash (o cualquier shell POSIX).

    cp .env.example .env                                  # después, configurar DB_PASSWORD
    docker compose build
    docker compose run --rm api composer install
    docker compose up -d
    docker compose exec api bin/cake migrations migrate
    docker compose exec api bin/cake seed_catalog         # 50 categorías, 100 marcas, 200k productos (~30 s)
    docker compose exec api vendor/bin/phpunit

La API queda en http://127.0.0.1:8765. Los tests usan su propia base (`catalog_rx_test`) y se niegan a correr si es la
de desarrollo.

## API

### `GET /api/products`

Busca productos activos, ordenados por nombre.

| Parámetro     | Tipo   | Descripción                                 |
|---------------|--------|---------------------------------------------|
| `q`           | texto  | Coincidencia en el nombre, sin distinguir mayúsculas |
| `category_id` | entero | Filtra por categoría                        |
| `brand_id`    | entero | Filtra por marca                            |
| `min_price`   | número | Precio mínimo (inclusive)                   |
| `max_price`   | número | Precio máximo (inclusive)                   |
| `page`        | entero | Número de página, por defecto 1             |
| `limit`       | entero | Tamaño de página, por defecto 20, máximo 100 |

    curl "http://127.0.0.1:8765/api/products?q=drill&limit=2"

Respuesta: `{"data": [...], "meta": {"page": 1, "per_page": 2, "total": …, "pages": …}}`. El header `Server-Timing`
informa el tiempo que tomó el servicio de búsqueda.

### `GET /api/reports/low-stock`

Productos activos por debajo de su stock mínimo, agrupados por categoría.

Respuesta: `{"data": [{"category_id": 1, "category_name": "…", "products": …, "missing_units": …}, ...]}`

## Estructura del proyecto

    config/Migrations/     Esquema, índices y tabla de versión del catálogo (SQL directo)
    src/Model/Table/       Tablas: consultas (finders), validación y reglas de aplicación
    src/Model/Behavior/    CatalogVersionBehavior: sube la versión del catálogo dentro de cada transacción de guardado
    src/Service/           Casos de uso: búsqueda de productos y reporte de stock, ambos cacheados con CatalogCache
    src/Controller/        Controllers finos: leen el request, llaman a un servicio y devuelven JSON
    src/Command/           seed_catalog y benchmark_cache
    benchmarks/            Scripts SQL de benchmark y sus resultados guardados

## Rendimiento

Todos los números salen de los archivos en [`benchmarks/results/`](benchmarks/results). Los tiempos son la tercera
ejecución de cada consulta, con los datos ya en memoria; los buffers son páginas de 8 KB leídas.

### Índices de búsqueda

Antes: lectura secuencial de ~3.950 páginas en cada consulta. Después: índices parciales en `(category_id, name)` y
`(brand_id, name)`, más un índice GIN de trigramas en `name`, todos `WHERE active`.

| Escenario                          | Antes   | Después |
|------------------------------------|---------|---------|
| A. Texto común, `q=drill`          | 78,0 ms | 51,2 ms |
| B. Categoría, página 1             | 21,8 ms | 0,42 ms |
| C. Categoría, página 150           | 22,4 ms | 11,8 ms |
| D. Total para paginar (count)      | 18,4 ms | 4,2 ms  |
| E. Texto poco frecuente, `q=12345` | 55,1 ms | 0,47 ms |

Un término común coincide con muchas filas, así que el índice no puede evitar mucho trabajo (A). Las páginas profundas
siguen pagando el `OFFSET`, que lee y descarta todas las filas anteriores (C).

### Caché

Caché de Redis de tipo *read-through* para la búsqueda y el reporte de stock bajo. Las claves incluyen una versión del
catálogo que se incrementa dentro de la misma transacción que cualquier cambio, así que una escritura revertida nunca
invalida el caché y no se borra nada a mano. Medido con `bin/cake benchmark_cache` dentro del contenedor:

|                         | Miss (mediana de 10) | Hit (mediana de 100) |
|-------------------------|----------------------|----------------------|
| Búsqueda, `q=drill`     | 79,88 ms             | 1,01 ms              |
| Reporte de stock bajo   | 23,59 ms             | 0,74 ms              |

### Índice de stock bajo y su costo de escritura

Un índice parcial con columnas incluidas (*covering*) resuelve el reporte con un *index-only scan*:
`(category_id) INCLUDE (stock, minimum_stock) WHERE active AND stock < minimum_stock`

|                          | Sin índice              | Con índice             |
|--------------------------|-------------------------|------------------------|
| Consulta del reporte     | 19,9 ms · 3.954 buffers | 3,95 ms · 37 buffers   |
| 10.000 updates de stock  | 44,3 ms · 0,7 MB de WAL | 379,7 ms · 10,0 MB de WAL |
| Updates HOT              | 10.000 / 10.000         | 0 / 10.000             |

**Trade-off:** indexar `stock` desactiva los HOT updates, así que cada cambio de stock escribe en todos los índices de
`products`. El índice compensa solo mientras haya menos de ~470 cambios de stock por cada reporte. Se conserva para
priorizar la latencia del reporte; en un catálogo con muchas escrituras, lo correcto sería quitarlo.

### Reproducir las mediciones

    docker compose exec -T postgres psql -U catalog_rx -d catalog_rx < benchmarks/search.sql
    docker compose exec -T postgres psql -U catalog_rx -d catalog_rx < benchmarks/reports.sql
    docker compose exec -T postgres psql -U catalog_rx -d catalog_rx < benchmarks/stock-updates.sql
    docker compose exec api bin/cake benchmark_cache

El seed usa una semilla aleatoria fija, así que todas las máquinas obtienen los mismos datos. `stock-updates.sql` corre
dentro de una transacción que se revierte.

## Límites conocidos

- **Paginación con OFFSET.** Las páginas profundas son más lentas. La paginación por *keyset* lo resolvería, pero
  cambia el contrato de la API.
- **Versión global del caché.** Cualquier cambio en el catálogo invalida todas las búsquedas cacheadas; la tasa de
  aciertos todavía no se mide.
- **Entorno.** En Windows con bind mount, cada request HTTP suma de 3 a 5 s por el sistema de archivos, así que los
  tiempos del caché se miden dentro del contenedor y no por HTTP.

## Hoja de ruta

- [x] Esquema del catálogo con restricciones (FKs, CHECKs, SKU/slug únicos)
- [x] Modelos con validación, reglas de aplicación y tests
- [x] Comando de seed (200k productos)
- [x] Endpoint de búsqueda inicial, medido
- [x] Índices con `EXPLAIN ANALYZE` de antes y después
- [x] Servicio de búsqueda con caché en Redis
- [x] Reporte de stock bajo con el trade-off del índice medido
- [ ] Endpoint de detalle de producto, medido sin caché
- [ ] Errores JSON (400/404) y tests de integración HTTP
- [ ] Tasa de aciertos del caché
- [ ] CI con GitHub Actions (PostgreSQL + Redis)
