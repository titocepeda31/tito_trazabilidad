# client_import_batches

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| client_import_batches | C | backend/private/client_import.php | 70 |
| client_import_batches | R | backend/private/client_import.php | 51 |
| client_import_batches | R | backend/private/client_import.php | 58 |

## Rutas candidatas

- [GET /clients/import/batches](../procesos/client_import-get-clients-import-batches-48.md)
- [POST /clients/import](../procesos/client_import-post-clients-import-53.md)

## Relaciones históricas de migraciones

- client_import_batches → businesses (database/035_client_import_batches.sql:17)
- client_import_batches → users (database/035_client_import_batches.sql:19)

## Triggers declarados

