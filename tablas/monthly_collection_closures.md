# monthly_collection_closures

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| monthly_collection_closures | C | backend/private/monthly_closures.php | 48 |
| monthly_collection_closures | R | backend/private/monthly_closures.php | 15 |
| monthly_collection_closures | R | backend/private/monthly_closures.php | 19 |
| monthly_collection_closures | R | backend/private/monthly_closures.php | 41 |

## Rutas candidatas

- [GET /reports/monthly-collections](../procesos/monthly_collections-get-reports-monthly-collections-134.md)
- [POST /reports/monthly-collections/close](../procesos/monthly_closures-post-reports-monthly-collections-close-33.md)
- [POST /reports/monthly-collections/reopen](../procesos/monthly_closures-post-reports-monthly-collections-reopen-53.md)

## Relaciones históricas de migraciones

- monthly_collection_closures → businesses (database/046_monthly_collection_closures.sql:17)
- monthly_collection_closures → users (database/046_monthly_collection_closures.sql:18)
- monthly_collection_reopenings → monthly_collection_closures (database/046_monthly_collection_closures.sql:30)

## Triggers declarados

