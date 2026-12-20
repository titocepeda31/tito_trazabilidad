# product_suppliers

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| product_suppliers | C | backend/private/origin_catalog.php | 134 |
| product_suppliers | C/U | backend/private/receipts.php | 19 |
| product_suppliers | D | backend/private/origin_catalog.php | 133 |
| product_suppliers | R | backend/private/origin_catalog.php | 107 |
| product_suppliers | R | backend/private/origin_catalog.php | 121 |

## Rutas candidatas

- [GET /origin-catalog/products](../procesos/origin_catalog-get-origin-catalog-products-100.md)
- [POST /receipts](../procesos/receipts-post-receipts-73.md)

## Relaciones históricas de migraciones

- product_suppliers → products (database/007_origin_catalog.sql:63)
- product_suppliers → suppliers (database/007_origin_catalog.sql:64)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | product_id | BIGINT UNSIGNED; NOT NULL | database/007_origin_catalog.sql | 58 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/007_origin_catalog.sql | 59 | condicional/candidato |
| CREATE | COLUMN | supplier_id | BIGINT UNSIGNED; NOT NULL | database/007_origin_catalog.sql | 60 | condicional/candidato |
| CREATE | PRIMARY | primary | (product_id, supplier_id) | database/007_origin_catalog.sql | 61 | condicional/candidato |
| CREATE | KEY | idx_product_supplier_tenant | (business_id, supplier_id) | database/007_origin_catalog.sql | 62 | condicional/candidato |
| CREATE | FOREIGN | fk_product_supplier_product | (product_id) → products(id) | database/007_origin_catalog.sql | 63 | condicional/candidato |
| CREATE | FOREIGN | fk_product_supplier_supplier | (business_id, supplier_id) → suppliers(business_id, id) | database/007_origin_catalog.sql | 64 | condicional/candidato |
