# sale_payment_lines

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| sale_payment_lines | C | backend/private/mixed_payments.php | 84 |
| sale_payment_lines | R | backend/private/bank_reconciliation.php | 43 |
| sale_payment_lines | R | backend/private/bank_reconciliation.php | 47 |
| sale_payment_lines | R | backend/private/bank_transfers.php | 92 |
| sale_payment_lines | R | backend/private/bank_transfers.php | 107 |
| sale_payment_lines | R | backend/private/bank_transfers.php | 108 |
| sale_payment_lines | R | backend/private/mixed_payments.php | 92 |
| sale_payment_lines | R | backend/private/mixed_payments.php | 104 |
| sale_payment_lines | R | backend/private/mixed_payments.php | 106 |
| sale_payment_lines | R | backend/private/mixed_refunds.php | 11 |
| sale_payment_lines | R | backend/private/mixed_refunds.php | 38 |
| sale_payment_lines | R | backend/private/monthly_collections.php | 87 |
| sale_payment_lines | R | backend/private/monthly_collections.php | 100 |

## Rutas candidatas

- [GET /cash/current](../procesos/cash_register-get-cash-current-242.md)
- [GET /reports/bank-reconciliation](../procesos/bank_reconciliation-get-reports-bank-reconciliation-117.md)
- [POST /credit/bank-transfers](../procesos/bank_transfers-post-credit-bank-transfers-234.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-277.md)
- [POST /dte/documents](../procesos/dte-post-dte-documents-189.md)
- [POST /reports/bank-reconciliation/card-settlement](../procesos/bank_card_settlements-post-reports-bank-reconciliation-card-settlement-34.md)
- [POST /reports/bank-reconciliation/match](../procesos/bank_reconciliation-post-reports-bank-reconciliation-match-135.md)
- [POST /reports/monthly-collections/close](../procesos/monthly_closures-post-reports-monthly-collections-close-33.md)
- [POST /sales](../procesos/index-post-sales-310.md)

## Relaciones históricas de migraciones

- sale_payment_lines → businesses (database/093_sale_payment_lines.sql:17)
- sale_payment_lines → sales (database/093_sale_payment_lines.sql:18)
- sale_payment_lines → users (database/093_sale_payment_lines.sql:19)
- sale_refund_lines → sale_payment_lines (database/095_mixed_sale_refund_lines.sql:16)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/093_sale_payment_lines.sql | 6 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/093_sale_payment_lines.sql | 6 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/093_sale_payment_lines.sql | 7 | condicional/candidato |
| CREATE | COLUMN | sale_id | BIGINT UNSIGNED; NOT NULL | database/093_sale_payment_lines.sql | 8 | condicional/candidato |
| CREATE | COLUMN | line_number | SMALLINT UNSIGNED; NOT NULL | database/093_sale_payment_lines.sql | 9 | condicional/candidato |
| CREATE | COLUMN | method | VARCHAR(24); NOT NULL | database/093_sale_payment_lines.sql | 10 | condicional/candidato |
| CREATE | COLUMN | amount_clp | BIGINT UNSIGNED; NOT NULL | database/093_sale_payment_lines.sql | 11 | condicional/candidato |
| CREATE | COLUMN | reference | VARCHAR(120); NULL | database/093_sale_payment_lines.sql | 12 | condicional/candidato |
| CREATE | COLUMN | created_by | BIGINT UNSIGNED; NOT NULL | database/093_sale_payment_lines.sql | 13 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/093_sale_payment_lines.sql | 14 | condicional/candidato |
| CREATE | UNIQUE | uq_sale_payment_line | (business_id, sale_id, line_number) | database/093_sale_payment_lines.sql | 15 | condicional/candidato |
| CREATE | KEY | idx_sale_payment_method | (business_id, method, created_at) | database/093_sale_payment_lines.sql | 16 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/093_sale_payment_lines.sql | 17 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (sale_id) → sales(id) | database/093_sale_payment_lines.sql | 18 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (created_by) → users(id) | database/093_sale_payment_lines.sql | 19 | condicional/candidato |
