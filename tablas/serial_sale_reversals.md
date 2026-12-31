# serial_sale_reversals

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| serial_sale_reversals | C | backend/private/serials.php | 92 |
| serial_sale_reversals | R | backend/private/advance_commercial_execution.php | 23 |
| serial_sale_reversals | R | backend/private/advance_reversals.php | 150 |
| serial_sale_reversals | R | backend/private/customer_returns.php | 96 |
| serial_sale_reversals | R | backend/private/customer_returns.php | 124 |
| serial_sale_reversals | R | backend/private/dashboard_profit.php | 48 |
| serial_sale_reversals | R | backend/private/habitual_credit.php | 175 |
| serial_sale_reversals | R | backend/private/management_dashboard.php | 56 |
| serial_sale_reversals | R | backend/private/serials.php | 80 |
| serial_sale_reversals | R | backend/private/serials.php | 90 |
| serial_sale_reversals | R | backend/private/service_cases.php | 62 |
| serial_sale_reversals | R | backend/private/service_cases.php | 69 |
| serial_sale_reversals | R | backend/private/service_cases.php | 105 |
| serial_sale_reversals | R | backend/private/service_cases.php | 223 |
| serial_sale_reversals | R | backend/private/traceability.php | 69 |

## Rutas candidatas

- [GET /reports/management-dashboard](../procesos/management_dashboard-get-reports-management-dashboard-99.md)
- [GET /returns/search](../procesos/customer_returns-get-returns-search-85.md)
- [GET /service/equipment](../procesos/service_cases-get-service-equipment-255.md)
- [GET /service/replacement-units](../procesos/service_cases-get-service-replacement-units-220.md)
- [GET /service/replacements](../procesos/service_cases-get-service-replacements-213.md)
- [POST /dte/documents](../procesos/dte-post-dte-documents-189.md)
- [POST /service/free-exchanges](../procesos/service_cases-post-service-free-exchanges-177.md)
- [POST /service/replacements](../procesos/service_cases-post-service-replacements-226.md)

## Relaciones históricas de migraciones

- serial_sale_reversals → credit_adjustments (database/024_credit_serial_reversals.sql:9)
- serial_sale_reversals → customer_returns (database/013_serial_returns.sql:18)
- serial_sale_reversals → serial_sale_units (database/013_serial_returns.sql:17)
- serial_sale_reversals → warehouses (database/013_serial_returns.sql:19)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | unit_id | BIGINT UNSIGNED; NOT NULL | database/013_serial_returns.sql | 6 | condicional/candidato |
| CREATE | COLUMN | sale_id | BIGINT UNSIGNED; NOT NULL | database/013_serial_returns.sql | 7 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/013_serial_returns.sql | 8 | condicional/candidato |
| CREATE | COLUMN | return_id | BIGINT UNSIGNED; NULL | database/013_serial_returns.sql | 9 | condicional/candidato |
| CREATE | COLUMN | warehouse_id | BIGINT UNSIGNED; NOT NULL | database/013_serial_returns.sql | 10 | condicional/candidato |
| CREATE | COLUMN | actor_id | BIGINT UNSIGNED; NOT NULL | database/013_serial_returns.sql | 11 | condicional/candidato |
| CREATE | COLUMN | reversal_kind | VARCHAR(24); NOT NULL | database/013_serial_returns.sql | 12 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/013_serial_returns.sql | 13 | condicional/candidato |
| CREATE | PRIMARY | primary | (unit_id, sale_id) | database/013_serial_returns.sql | 14 | condicional/candidato |
| CREATE | KEY | idx_serial_reversal_sale | (business_id, sale_id) | database/013_serial_returns.sql | 15 | condicional/candidato |
| CREATE | KEY | idx_serial_reversal_return | (business_id, return_id) | database/013_serial_returns.sql | 16 | condicional/candidato |
| CREATE | FOREIGN | fk_serial_reversal_sale_unit | (unit_id, sale_id) → serial_sale_units(unit_id, sale_id) | database/013_serial_returns.sql | 17 | condicional/candidato |
| CREATE | FOREIGN | fk_serial_reversal_return | (return_id) → customer_returns(id) | database/013_serial_returns.sql | 18 | condicional/candidato |
| CREATE | FOREIGN | fk_serial_reversal_wh | (warehouse_id) → warehouses(id) | database/013_serial_returns.sql | 19 | condicional/candidato |
| ADD | COLUMN | credit_adjustment_id | BIGINT UNSIGNED; NULL | database/024_credit_serial_reversals.sql | 4 | condicional/candidato |
| CREATE | INDEX | idx_serial_reversal_credit | (business_id, credit_adjustment_id) | database/024_credit_serial_reversals.sql | 5 | condicional/candidato |
| ADD | FOREIGN | fk_serial_reversal_credit | (credit_adjustment_id) → credit_adjustments(id) | database/024_credit_serial_reversals.sql | 8 | declarado |
