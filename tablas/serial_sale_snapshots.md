# serial_sale_snapshots

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| serial_sale_snapshots | C | backend/private/advance_dispatches.php | 138 |
| serial_sale_snapshots | C | backend/private/habitual_credit.php | 388 |
| serial_sale_snapshots | C | backend/private/quotes.php | 717 |
| serial_sale_snapshots | C | backend/public/index.php | 404 |
| serial_sale_snapshots | R | backend/private/advance_dispatches.php | 133 |
| serial_sale_snapshots | R | backend/private/customer_returns.php | 92 |
| serial_sale_snapshots | R | backend/private/customer_returns.php | 101 |
| serial_sale_snapshots | R | backend/private/customer_returns.php | 114 |
| serial_sale_snapshots | R | backend/private/serials.php | 156 |
| serial_sale_snapshots | R | backend/private/service_cases.php | 20 |
| serial_sale_snapshots | R | backend/private/service_cases.php | 69 |
| serial_sale_snapshots | R | backend/private/service_cases.php | 223 |
| serial_sale_snapshots | R | backend/private/service_cases.php | 258 |
| serial_sale_snapshots | R | backend/private/traceability.php | 69 |
| serial_sale_snapshots | R | backend/private/users_sales.php | 189 |
| serial_sale_snapshots | R | backend/private/warranties.php | 108 |
| serial_sale_snapshots | R | backend/public/index.php | 358 |

## Rutas candidatas

- [GET /returns/search](../procesos/customer_returns-get-returns-search-83.md)
- [GET /serials/units](../procesos/serials-get-serials-units-152.md)
- [GET /service/equipment](../procesos/service_cases-get-service-equipment-255.md)
- [GET /service/replacement-units](../procesos/service_cases-get-service-replacement-units-220.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-274.md)
- [POST /sales](../procesos/index-post-sales-290.md)
- [POST /service/cases](../procesos/service_cases-post-service-cases-286.md)
- [POST /service/free-exchanges](../procesos/service_cases-post-service-free-exchanges-177.md)
- [POST /service/replacements](../procesos/service_cases-post-service-replacements-226.md)
- [POST /service/warranties](../procesos/service_cases-post-service-warranties-261.md)

## Relaciones históricas de migraciones

- serial_sale_snapshots → businesses (database/011_serial_sales.sql:11)
- serial_sale_snapshots → sales (database/011_serial_sales.sql:10)
- serial_sale_units → serial_sale_snapshots (database/011_serial_sales.sql:22)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | sale_id | BIGINT UNSIGNED; NOT NULL | database/011_serial_sales.sql | 3 | condicional/candidato |
| CREATE | PRIMARY | primary | (sale_id) | database/011_serial_sales.sql | 3 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/011_serial_sales.sql | 4 | condicional/candidato |
| CREATE | COLUMN | client_id | BIGINT UNSIGNED; NOT NULL | database/011_serial_sales.sql | 5 | condicional/candidato |
| CREATE | COLUMN | client_name | VARCHAR(150); NOT NULL | database/011_serial_sales.sql | 6 | condicional/candidato |
| CREATE | COLUMN | payload_hash | CHAR(64); NOT NULL | database/011_serial_sales.sql | 7 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/011_serial_sales.sql | 8 | condicional/candidato |
| CREATE | KEY | idx_serial_sale_client | (business_id, client_id) | database/011_serial_sales.sql | 9 | condicional/candidato |
| CREATE | FOREIGN | fk_serial_sale_sale | (sale_id) → sales(id) | database/011_serial_sales.sql | 10 | condicional/candidato |
| CREATE | FOREIGN | fk_serial_sale_business | (business_id) → businesses(id) | database/011_serial_sales.sql | 11 | condicional/candidato |
