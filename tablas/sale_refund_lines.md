# sale_refund_lines

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| sale_refund_lines | C | backend/private/mixed_refunds.php | 53 |
| sale_refund_lines | R | backend/private/advance_refund_qa.php | 69 |
| sale_refund_lines | R | backend/private/bank_reconciliation.php | 47 |
| sale_refund_lines | R | backend/private/mixed_refunds.php | 11 |
| sale_refund_lines | R | backend/private/mixed_refunds.php | 38 |
| sale_refund_lines | R | backend/private/monthly_collections.php | 100 |

## Rutas candidatas

- [GET /reports/bank-reconciliation](../procesos/bank_reconciliation-get-reports-bank-reconciliation-117.md)
- [POST /reports/bank-reconciliation/card-settlement](../procesos/bank_card_settlements-post-reports-bank-reconciliation-card-settlement-34.md)
- [POST /reports/bank-reconciliation/match](../procesos/bank_reconciliation-post-reports-bank-reconciliation-match-135.md)
- [POST /reports/monthly-collections/close](../procesos/monthly_closures-post-reports-monthly-collections-close-33.md)

## Relaciones históricas de migraciones

- sale_refund_lines → businesses (database/095_mixed_sale_refund_lines.sql:14)
- sale_refund_lines → customer_returns (database/095_mixed_sale_refund_lines.sql:15)
- sale_refund_lines → sale_payment_lines (database/095_mixed_sale_refund_lines.sql:16)
- sale_refund_lines → users (database/095_mixed_sale_refund_lines.sql:17)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/095_mixed_sale_refund_lines.sql | 4 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/095_mixed_sale_refund_lines.sql | 4 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/095_mixed_sale_refund_lines.sql | 5 | condicional/candidato |
| CREATE | COLUMN | return_id | BIGINT UNSIGNED; NOT NULL | database/095_mixed_sale_refund_lines.sql | 6 | condicional/candidato |
| CREATE | COLUMN | payment_line_id | BIGINT UNSIGNED; NOT NULL | database/095_mixed_sale_refund_lines.sql | 7 | condicional/candidato |
| CREATE | COLUMN | amount_clp | BIGINT UNSIGNED; NOT NULL | database/095_mixed_sale_refund_lines.sql | 8 | condicional/candidato |
| CREATE | COLUMN | reference | VARCHAR(120); NULL | database/095_mixed_sale_refund_lines.sql | 9 | condicional/candidato |
| CREATE | COLUMN | created_by | BIGINT UNSIGNED; NOT NULL | database/095_mixed_sale_refund_lines.sql | 10 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/095_mixed_sale_refund_lines.sql | 11 | condicional/candidato |
| CREATE | UNIQUE | uq_mixed_refund_return_payment | (business_id, return_id, payment_line_id) | database/095_mixed_sale_refund_lines.sql | 12 | condicional/candidato |
| CREATE | KEY | idx_mixed_refund_payment | (business_id, payment_line_id) | database/095_mixed_sale_refund_lines.sql | 13 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/095_mixed_sale_refund_lines.sql | 14 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (return_id) → customer_returns(id) | database/095_mixed_sale_refund_lines.sql | 15 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (payment_line_id) → sale_payment_lines(id) | database/095_mixed_sale_refund_lines.sql | 16 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (created_by) → users(id) | database/095_mixed_sale_refund_lines.sql | 17 | condicional/candidato |
