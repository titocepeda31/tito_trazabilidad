# brands

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| brands | R | backend/private/origin_catalog.php | 81 |
| brands | R | backend/private/pilot_setup.php | 29 |
| brands | R | backend/private/traceability.php | 9 |

## Rutas candidatas

- [GET /pilot/setup](../procesos/pilot_setup-get-pilot-setup-8.md)
- [GET /traceability/units](../procesos/traceability-get-traceability-units-48.md)

## Relaciones históricas de migraciones

- brands → businesses (database/007_origin_catalog.sql:25)
- brands → manufacturers (database/007_origin_catalog.sql:26)
- product_origins → brands (database/007_origin_catalog.sql:55)

## Triggers declarados

