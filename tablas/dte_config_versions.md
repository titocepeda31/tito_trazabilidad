# dte_config_versions

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| dte_config_versions | C | backend/private/dte.php | 126 |
| dte_config_versions | R | backend/private/dte.php | 12 |
| dte_config_versions | R | backend/private/dte.php | 120 |

## Rutas candidatas

- [POST /dte/config](../procesos/dte-post-dte-config-112.md)
- [POST /dte/documents](../procesos/dte-post-dte-documents-143.md)
- [POST /products/import](../procesos/index-post-products-import-232.md)

## Relaciones históricas de migraciones

- dte_config_versions → businesses (database/036_dte_drafts.sql:17)
- dte_config_versions → users (database/036_dte_drafts.sql:19)
- dte_dispatch_guide_drafts → dte_config_versions (database/058_dte_dispatch_guide_drafts.sql:29)
- dte_documents → dte_config_versions (database/036_dte_drafts.sql:47)

## Triggers declarados

