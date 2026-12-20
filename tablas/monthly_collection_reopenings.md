# monthly_collection_reopenings

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| monthly_collection_reopenings | C | backend/private/monthly_closures.php | 65 |
| monthly_collection_reopenings | R | backend/private/monthly_closures.php | 15 |
| monthly_collection_reopenings | R | backend/private/monthly_closures.php | 60 |

## Rutas candidatas

- [GET /reports/monthly-collections](../procesos/monthly_collections-get-reports-monthly-collections-134.md)
- [POST /reports/monthly-collections/close](../procesos/monthly_closures-post-reports-monthly-collections-close-33.md)
- [POST /reports/monthly-collections/reopen](../procesos/monthly_closures-post-reports-monthly-collections-reopen-53.md)

## Relaciones históricas de migraciones

- monthly_collection_reopenings → businesses (database/046_monthly_collection_closures.sql:31)
- monthly_collection_reopenings → monthly_collection_closures (database/046_monthly_collection_closures.sql:30)
- monthly_collection_reopenings → users (database/046_monthly_collection_closures.sql:32)

## Triggers declarados

