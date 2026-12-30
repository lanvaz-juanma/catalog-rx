**Español** · [English](README.md)

# catalog-rx

API REST para un catálogo de productos legado, creada para demostrar **cómo detectar y optimizar consultas lentas con evidencia**: primero se mide la versión inicial sin optimizar (*naive*) y luego cada mejora se justifica con `EXPLAIN ANALYZE` y métricas reales.

> ~ En desarrollo (W.I.P.). Ver la hoja de ruta más abajo ~

## Stack tecnológico
PHP 8.5 · CakePHP 5 · PostgreSQL 18 · Redis · Docker Compose · PHPUnit

## Principios
- **Medir antes de optimizar.** Ningún índice o caché se agrega sin una medición de antes y después.
- **KISS.** Las clases `Table` de CakePHP funcionan como repositorio; los servicios se usan solo donde hay lógica de caso de uso (búsqueda + caché, reportes).
- **Integridad en dos capas.** Las validaciones y reglas de aplicación devuelven errores claros; las restricciones (*constraints*) de la base de datos son la última línea de defensa.

## Primeros pasos
    cp .env.example .env        # PowerShell: Copy-Item .env.example .env
    # editar .env y configurar DB_PASSWORD
    docker compose build
    docker compose run --rm api composer install
    docker compose up -d
    docker compose exec api bin/cake migrations migrate
    docker compose exec api vendor/bin/phpunit

## Hoja de ruta (Roadmap)
- [x] Esquema del catálogo con restricciones (FKs, CHECKs, SKU/slug únicos)
- [x] Modelos con validaciones, reglas de aplicación y tests
- [x] Comando de *seed* (~200k productos)
- [x] Endpoint de búsqueda sin optimizar (*naive*), medido
- [x] Índices con comparativa de `EXPLAIN ANALYZE` (antes y después)
- [ ] Servicio de búsqueda con caché en Redis
- [ ] Reportes de stock
