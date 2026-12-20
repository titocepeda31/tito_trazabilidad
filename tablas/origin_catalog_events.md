# origin_catalog_events

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| origin_catalog_events | C | backend/private/origin_catalog.php | 41 |

## Rutas candidatas

- [POST /receipts/xml/supplier](../procesos/receipt_xml-post-receipts-xml-supplier-149.md)

## Relaciones históricas de migraciones


## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/007_origin_catalog.sql | 67 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/007_origin_catalog.sql | 67 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/007_origin_catalog.sql | 68 | condicional/candidato |
| CREATE | COLUMN | actor_id | BIGINT UNSIGNED; NOT NULL | database/007_origin_catalog.sql | 69 | condicional/candidato |
| CREATE | COLUMN | entity_type | VARCHAR(30); NOT NULL | database/007_origin_catalog.sql | 70 | condicional/candidato |
| CREATE | COLUMN | entity_id | BIGINT UNSIGNED; NOT NULL | database/007_origin_catalog.sql | 71 | condicional/candidato |
| CREATE | COLUMN | details | TEXT; NOT NULL | database/007_origin_catalog.sql | 72 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/007_origin_catalog.sql | 73 | condicional/candidato |
| CREATE | KEY | idx_origin_events | (business_id, id) | database/007_origin_catalog.sql | 74 | condicional/candidato |
