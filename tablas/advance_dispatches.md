# advance_dispatches

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| advance_dispatches | C | backend/private/advance_dispatches.php | 160 |
| advance_dispatches | R | backend/private/advance_dispatches.php | 26 |
| advance_dispatches | R | backend/private/advance_dispatches.php | 61 |
| advance_dispatches | R | backend/private/advance_dispatches.php | 87 |
| advance_dispatches | R | backend/private/advance_dispatches.php | 217 |
| advance_dispatches | R | backend/private/advance_dispatches.php | 242 |
| advance_dispatches | R | backend/private/advance_dispatches.php | 254 |
| advance_dispatches | R | backend/private/advance_dispatches.php | 261 |
| advance_dispatches | R | backend/private/advance_dispatches.php | 278 |
| advance_dispatches | R | backend/private/advance_dispatches.php | 301 |
| advance_dispatches | R | backend/private/advance_dispatches.php | 307 |
| advance_dispatches | R | backend/private/advance_guide_document.php | 54 |
| advance_dispatches | R | backend/private/advance_reversals.php | 51 |
| advance_dispatches | R | backend/private/advance_reversals.php | 57 |
| advance_dispatches | R | backend/private/advance_reversals.php | 64 |
| advance_dispatches | R | backend/private/advance_reversals.php | 135 |
| advance_dispatches | R | backend/private/advance_warranties.php | 81 |
| advance_dispatches | R | backend/private/advance_warranties.php | 118 |
| advance_dispatches | U | backend/private/advance_dispatches.php | 188 |
| advance_dispatches | U | backend/private/advance_dispatches.php | 316 |

## Rutas candidatas

- [GET /dte/advance-dispatches](../procesos/advance_dispatches-get-dte-advance-dispatches-249.md)
- [POST /dte/documents](../procesos/dte-post-dte-documents-189.md)
- [POST /sales](../procesos/index-post-sales-321.md)

## Relaciones históricas de migraciones

- advance_dispatch_items → advance_dispatches (database/101_advance_dispatches.sql:51)
- advance_dispatches → businesses (database/101_advance_dispatches.sql:30)
- advance_dispatches → dte_sale_test_attempts (database/101_advance_dispatches.sql:35)
- advance_dispatches → sales (database/101_advance_dispatches.sql:32)
- advance_dispatches → serial_reservations (database/101_advance_dispatches.sql:31)
- advance_dispatches → users (database/101_advance_dispatches.sql:34)
- advance_dispatches → warehouses (database/101_advance_dispatches.sql:33)
- advance_reversal_execution_items → advance_dispatches (database/104_advance_reversal_executions.sql:77)
- sale_warranty_coverages → advance_dispatches (database/102_advance_dispatch_warranties.sql:57)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/101_advance_dispatches.sql | 7 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/101_advance_dispatches.sql | 7 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/101_advance_dispatches.sql | 8 | condicional/candidato |
| CREATE | COLUMN | reservation_id | BIGINT UNSIGNED; NOT NULL | database/101_advance_dispatches.sql | 9 | condicional/candidato |
| CREATE | COLUMN | sale_id | BIGINT UNSIGNED; NOT NULL | database/101_advance_dispatches.sql | 10 | condicional/candidato |
| CREATE | COLUMN | warehouse_id | BIGINT UNSIGNED; NOT NULL | database/101_advance_dispatches.sql | 11 | condicional/candidato |
| CREATE | COLUMN | created_by | BIGINT UNSIGNED; NOT NULL | database/101_advance_dispatches.sql | 12 | condicional/candidato |
| CREATE | COLUMN | test_invoice_attempt_id | BIGINT UNSIGNED; NOT NULL | database/101_advance_dispatches.sql | 13 | condicional/candidato |
| CREATE | COLUMN | test_invoice_folio | BIGINT UNSIGNED; NOT NULL | database/101_advance_dispatches.sql | 14 | condicional/candidato |
| CREATE | COLUMN | request_id | CHAR(36); NOT NULL | database/101_advance_dispatches.sql | 15 | condicional/candidato |
| CREATE | COLUMN | payload_hash | CHAR(64); NOT NULL | database/101_advance_dispatches.sql | 16 | condicional/candidato |
| CREATE | COLUMN | completes_commitment | TINYINT UNSIGNED; NOT NULL; DEFAULT declarado | database/101_advance_dispatches.sql | 17 | condicional/candidato |
| CREATE | COLUMN | guide_snapshot_json | MEDIUMTEXT; NULL | database/101_advance_dispatches.sql | 18 | condicional/candidato |
| CREATE | COLUMN | guide_snapshot_sha256 | CHAR(64); NULL | database/101_advance_dispatches.sql | 19 | condicional/candidato |
| CREATE | COLUMN | guide_request_id | CHAR(36); NULL | database/101_advance_dispatches.sql | 20 | condicional/candidato |
| CREATE | COLUMN | guide_payload_hash | CHAR(64); NULL | database/101_advance_dispatches.sql | 21 | condicional/candidato |
| CREATE | COLUMN | guide_created_by | BIGINT UNSIGNED; NULL | database/101_advance_dispatches.sql | 22 | condicional/candidato |
| CREATE | COLUMN | guide_created_at | DATETIME; NULL | database/101_advance_dispatches.sql | 23 | condicional/candidato |
| CREATE | UNIQUE | uq_adv_guide_request | (business_id, guide_request_id) | database/101_advance_dispatches.sql | 24 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/101_advance_dispatches.sql | 25 | condicional/candidato |
| CREATE | UNIQUE | uq_adv_dispatch_request | (business_id, request_id) | database/101_advance_dispatches.sql | 26 | condicional/candidato |
| CREATE | UNIQUE | uq_adv_dispatch_tenant | (business_id, id) | database/101_advance_dispatches.sql | 27 | condicional/candidato |
| CREATE | KEY | ix_adv_dispatch_reservation | (business_id, reservation_id, id) | database/101_advance_dispatches.sql | 28 | condicional/candidato |
| CREATE | KEY | ix_adv_dispatch_sale | (business_id, sale_id, id) | database/101_advance_dispatches.sql | 29 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/101_advance_dispatches.sql | 30 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (reservation_id) → serial_reservations(id) | database/101_advance_dispatches.sql | 31 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (sale_id) → sales(id) | database/101_advance_dispatches.sql | 32 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (warehouse_id) → warehouses(id) | database/101_advance_dispatches.sql | 33 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (created_by) → users(id) | database/101_advance_dispatches.sql | 34 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (test_invoice_attempt_id) → dte_sale_test_attempts(id) | database/101_advance_dispatches.sql | 35 | condicional/candidato |
| ADD | UNIQUE | uq_adv104_dispatch_scope | (business_id, sale_id, id) | database/104_advance_reversal_executions.sql | 25 | condicional/candidato |
