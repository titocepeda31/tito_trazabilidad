# advance_reversal_plans

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| advance_reversal_plans | C | backend/private/advance_reversals.php | 312 |
| advance_reversal_plans | R | backend/private/advance_reversals.php | 99 |
| advance_reversal_plans | R | backend/private/advance_reversals.php | 108 |
| advance_reversal_plans | R | backend/private/advance_reversals.php | 173 |
| advance_reversal_plans | R | backend/private/advance_reversals.php | 275 |
| advance_reversal_plans | R | backend/private/advance_reversals.php | 282 |
| advance_reversal_plans | R | backend/private/advance_reversals.php | 302 |

## Rutas candidatas

- [GET /sales/reservations](../procesos/reservations-get-sales-reservations-67.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-277.md)
- [POST /products/import](../procesos/index-post-products-import-235.md)
- [POST /receipts](../procesos/receipts-post-receipts-73.md)
- [POST /sales](../procesos/index-post-sales-310.md)
- [POST /sales/reservations](../procesos/reservations-post-sales-reservations-88.md)
- [POST /serials/opening](../procesos/serial_opening-post-serials-opening-34.md)
- [POST /service/free-exchanges](../procesos/service_cases-post-service-free-exchanges-177.md)
- [POST /stock/adjust](../procesos/index-post-stock-adjust-506.md)
- [POST /stock/adjust-by-location](../procesos/pilot_completion-post-stock-adjust-by-location-49.md)
- [POST /warehouse-transfers](../procesos/warehouses-post-warehouse-transfers-588.md)

## Relaciones históricas de migraciones

- advance_reversal_executions → advance_reversal_plans (database/104_advance_reversal_executions.sql:55)
- advance_reversal_plans → businesses (database/103_advance_reversal_plans.sql:17)
- advance_reversal_plans → sales (database/103_advance_reversal_plans.sql:18)
- advance_reversal_plans → serial_reservations (database/103_advance_reversal_plans.sql:19)
- advance_reversal_plans → users (database/103_advance_reversal_plans.sql:20)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/103_advance_reversal_plans.sql | 4 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/103_advance_reversal_plans.sql | 4 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/103_advance_reversal_plans.sql | 5 | condicional/candidato |
| CREATE | COLUMN | sale_id | BIGINT UNSIGNED; NOT NULL | database/103_advance_reversal_plans.sql | 6 | condicional/candidato |
| CREATE | COLUMN | reservation_id | BIGINT UNSIGNED; NOT NULL | database/103_advance_reversal_plans.sql | 7 | condicional/candidato |
| CREATE | COLUMN | created_by | BIGINT UNSIGNED; NOT NULL | database/103_advance_reversal_plans.sql | 8 | condicional/candidato |
| CREATE | COLUMN | request_id | CHAR(36); NOT NULL | database/103_advance_reversal_plans.sql | 9 | condicional/candidato |
| CREATE | COLUMN | payload_sha256 | CHAR(64); NOT NULL | database/103_advance_reversal_plans.sql | 10 | condicional/candidato |
| CREATE | COLUMN | snapshot_json | MEDIUMTEXT; NOT NULL | database/103_advance_reversal_plans.sql | 11 | condicional/candidato |
| CREATE | COLUMN | snapshot_sha256 | CHAR(64); NOT NULL | database/103_advance_reversal_plans.sql | 12 | condicional/candidato |
| CREATE | COLUMN | reason | VARCHAR(250); NOT NULL | database/103_advance_reversal_plans.sql | 13 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/103_advance_reversal_plans.sql | 14 | condicional/candidato |
| CREATE | UNIQUE | uq_adv_reversal_request | (business_id, request_id) | database/103_advance_reversal_plans.sql | 15 | condicional/candidato |
| CREATE | KEY | ix_adv_reversal_sale | (business_id, sale_id, id) | database/103_advance_reversal_plans.sql | 16 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/103_advance_reversal_plans.sql | 17 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (sale_id) → sales(id) | database/103_advance_reversal_plans.sql | 18 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (reservation_id) → serial_reservations(id) | database/103_advance_reversal_plans.sql | 19 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (created_by) → users(id) | database/103_advance_reversal_plans.sql | 20 | condicional/candidato |
| ADD | UNIQUE | uq_adv104_plan_scope | (business_id, id, sale_id) | database/104_advance_reversal_executions.sql | 9 | condicional/candidato |
