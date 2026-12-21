# dte_config_versions

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| dte_config_versions | C | backend/private/dte.php | 172 |
| dte_config_versions | R | backend/private/dte.php | 12 |
| dte_config_versions | R | backend/private/dte.php | 166 |

## Rutas candidatas

- [POST /dte/config](../procesos/dte-post-dte-config-158.md)
- [POST /dte/documents](../procesos/dte-post-dte-documents-189.md)
- [POST /products/import](../procesos/index-post-products-import-233.md)

## Relaciones históricas de migraciones

- dte_config_versions → businesses (database/036_dte_drafts.sql:17)
- dte_config_versions → users (database/036_dte_drafts.sql:19)
- dte_dispatch_guide_drafts → dte_config_versions (database/058_dte_dispatch_guide_drafts.sql:29)
- dte_documents → dte_config_versions (database/036_dte_drafts.sql:47)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/036_dte_drafts.sql | 4 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/036_dte_drafts.sql | 4 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/036_dte_drafts.sql | 5 | condicional/candidato |
| CREATE | COLUMN | actor_id | BIGINT UNSIGNED; NOT NULL | database/036_dte_drafts.sql | 6 | condicional/candidato |
| CREATE | COLUMN | provider | ENUM(valores omitidos); NOT NULL; DEFAULT declarado | database/036_dte_drafts.sql | 7 | condicional/candidato |
| CREATE | COLUMN | issuer_json | TEXT; NOT NULL | database/036_dte_drafts.sql | 8 | condicional/candidato |
| CREATE | COLUMN | price_basis | ENUM(valores omitidos); NOT NULL; DEFAULT declarado | database/036_dte_drafts.sql | 9 | condicional/candidato |
| CREATE | COLUMN | evidence_reference | VARCHAR(250); NOT NULL | database/036_dte_drafts.sql | 10 | condicional/candidato |
| CREATE | COLUMN | request_id | CHAR(36); NOT NULL | database/036_dte_drafts.sql | 11 | condicional/candidato |
| CREATE | COLUMN | payload_hash | CHAR(64); NOT NULL | database/036_dte_drafts.sql | 12 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/036_dte_drafts.sql | 13 | condicional/candidato |
| CREATE | UNIQUE | uq_dte_config_request | (business_id, request_id) | database/036_dte_drafts.sql | 14 | condicional/candidato |
| CREATE | KEY | idx_dte_config_latest | (business_id, id) | database/036_dte_drafts.sql | 15 | condicional/candidato |
| CREATE | FOREIGN | fk_dte_config_business | (business_id) → businesses(id) | database/036_dte_drafts.sql | 16 | condicional/candidato |
| CREATE | FOREIGN | fk_dte_config_actor | (actor_id) → users(id) | database/036_dte_drafts.sql | 18 | condicional/candidato |
