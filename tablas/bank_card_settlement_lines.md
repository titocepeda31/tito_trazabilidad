# bank_card_settlement_lines

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| bank_card_settlement_lines | C | backend/private/bank_card_settlements.php | 51 |
| bank_card_settlement_lines | R | backend/private/bank_card_settlements.php | 13 |
| bank_card_settlement_lines | R | backend/private/bank_card_settlements.php | 15 |
| bank_card_settlement_lines | U | backend/private/bank_card_settlements.php | 63 |

## Rutas candidatas

- [GET /reports/bank-reconciliation](../procesos/bank_reconciliation-get-reports-bank-reconciliation-111.md)
- [POST /reports/bank-reconciliation/card-settlement](../procesos/bank_card_settlements-post-reports-bank-reconciliation-card-settlement-34.md)
- [POST /reports/bank-reconciliation/card-settlement-reverse](../procesos/bank_card_settlements-post-reports-bank-reconciliation-card-settlement-reverse-55.md)
- [POST /reports/bank-reconciliation/match](../procesos/bank_reconciliation-post-reports-bank-reconciliation-match-129.md)

## Relaciones históricas de migraciones

- bank_card_settlement_lines → bank_card_settlements (database/048_bank_card_settlements.sql:45)
- bank_card_settlement_lines → businesses (database/048_bank_card_settlements.sql:44)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/048_bank_card_settlements.sql | 34 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/048_bank_card_settlements.sql | 34 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/048_bank_card_settlements.sql | 35 | condicional/candidato |
| CREATE | COLUMN | settlement_id | BIGINT UNSIGNED; NOT NULL | database/048_bank_card_settlements.sql | 36 | condicional/candidato |
| CREATE | COLUMN | source_kind | ENUM(valores omitidos); NOT NULL | database/048_bank_card_settlements.sql | 37 | condicional/candidato |
| CREATE | COLUMN | source_id | BIGINT UNSIGNED; NOT NULL | database/048_bank_card_settlements.sql | 38 | condicional/candidato |
| CREATE | COLUMN | source_on | DATE; NOT NULL | database/048_bank_card_settlements.sql | 39 | condicional/candidato |
| CREATE | COLUMN | amount_clp | BIGINT UNSIGNED; NOT NULL | database/048_bank_card_settlements.sql | 40 | condicional/candidato |
| CREATE | COLUMN | active_slot | TINYINT UNSIGNED; NULL; DEFAULT declarado | database/048_bank_card_settlements.sql | 41 | condicional/candidato |
| CREATE | UNIQUE | uq_card_settlement_source | (business_id, source_kind, source_id, active_slot) | database/048_bank_card_settlements.sql | 42 | condicional/candidato |
| CREATE | UNIQUE | uq_card_settlement_line | (settlement_id, source_kind, source_id) | database/048_bank_card_settlements.sql | 43 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/048_bank_card_settlements.sql | 44 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (settlement_id) → bank_card_settlements(id) | database/048_bank_card_settlements.sql | 45 | condicional/candidato |
| CREATE | CHECK | sin nombre | expresión omitida; consultar migración | database/048_bank_card_settlements.sql | 46 | condicional/candidato |
| CREATE | CHECK | sin nombre | expresión omitida; consultar migración | database/048_bank_card_settlements.sql | 47 | condicional/candidato |
| MODIFY | COLUMN | source_kind | ENUM(valores omitidos); NOT NULL | database/094_mixed_payment_bank_sources.sql | 8 | declarado |
