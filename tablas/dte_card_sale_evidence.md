# dte_card_sale_evidence

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| dte_card_sale_evidence | C | backend/private/dte_card_policy.php | 93 |
| dte_card_sale_evidence | R | backend/private/dte_card_policy.php | 31 |
| dte_card_sale_evidence | R | backend/private/dte_card_policy.php | 84 |
| dte_card_sale_evidence | R | backend/private/dte_commercial_reconciliation.php | 106 |
| dte_card_sale_evidence | R | backend/private/dte_originals.php | 148 |
| dte_card_sale_evidence | R | backend/private/dte_registry.php | 104 |

## Rutas candidatas

- [GET /dte/sales-review](../procesos/dte_registry-get-dte-sales-review-133.md)
- [POST /dte/documents](../procesos/dte-post-dte-documents-143.md)

## Relaciones históricas de migraciones

- dte_card_sale_evidence → businesses (database/049_dte_card_payment_policy.sql:46)
- dte_card_sale_evidence → dte_payment_policies (database/049_dte_card_payment_policy.sql:48)
- dte_card_sale_evidence → sales (database/049_dte_card_payment_policy.sql:47)
- dte_card_sale_evidence → users (database/049_dte_card_payment_policy.sql:49)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/049_dte_card_payment_policy.sql | 25 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/049_dte_card_payment_policy.sql | 25 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/049_dte_card_payment_policy.sql | 26 | condicional/candidato |
| CREATE | COLUMN | sale_id | BIGINT UNSIGNED; NOT NULL | database/049_dte_card_payment_policy.sql | 27 | condicional/candidato |
| CREATE | COLUMN | policy_id | BIGINT UNSIGNED; NOT NULL | database/049_dte_card_payment_policy.sql | 28 | condicional/candidato |
| CREATE | COLUMN | document_type | SMALLINT UNSIGNED; NOT NULL | database/049_dte_card_payment_policy.sql | 29 | condicional/candidato |
| CREATE | COLUMN | document_route | ENUM(valores omitidos); NOT NULL | database/049_dte_card_payment_policy.sql | 30 | condicional/candidato |
| CREATE | COLUMN | paid_on | DATE; NOT NULL | database/049_dte_card_payment_policy.sql | 31 | condicional/candidato |
| CREATE | COLUMN | amount_clp | BIGINT UNSIGNED; NOT NULL | database/049_dte_card_payment_policy.sql | 32 | condicional/candidato |
| CREATE | COLUMN | terminal_alias | VARCHAR(80); NOT NULL | database/049_dte_card_payment_policy.sql | 33 | condicional/candidato |
| CREATE | COLUMN | operation_reference | VARCHAR(120); NOT NULL | database/049_dte_card_payment_policy.sql | 34 | condicional/candidato |
| CREATE | COLUMN | authorization_code | VARCHAR(80); NULL | database/049_dte_card_payment_policy.sql | 35 | condicional/candidato |
| CREATE | COLUMN | external_folio | VARCHAR(30); NULL | database/049_dte_card_payment_policy.sql | 36 | condicional/candidato |
| CREATE | COLUMN | evidence_reference | VARCHAR(250); NOT NULL | database/049_dte_card_payment_policy.sql | 37 | condicional/candidato |
| CREATE | COLUMN | actor_id | BIGINT UNSIGNED; NOT NULL | database/049_dte_card_payment_policy.sql | 38 | condicional/candidato |
| CREATE | COLUMN | request_id | CHAR(36); NOT NULL | database/049_dte_card_payment_policy.sql | 39 | condicional/candidato |
| CREATE | COLUMN | payload_hash | CHAR(64); NOT NULL | database/049_dte_card_payment_policy.sql | 40 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/049_dte_card_payment_policy.sql | 41 | condicional/candidato |
| CREATE | UNIQUE | uq_dte_card_sale | (business_id, sale_id) | database/049_dte_card_payment_policy.sql | 42 | condicional/candidato |
| CREATE | UNIQUE | uq_dte_card_request | (business_id, request_id) | database/049_dte_card_payment_policy.sql | 43 | condicional/candidato |
| CREATE | UNIQUE | uq_dte_card_operation | (business_id, terminal_alias, paid_on, operation_reference) | database/049_dte_card_payment_policy.sql | 44 | condicional/candidato |
| CREATE | UNIQUE | uq_dte_external_folio | (business_id, document_type, external_folio) | database/049_dte_card_payment_policy.sql | 45 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/049_dte_card_payment_policy.sql | 46 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (sale_id) → sales(id) | database/049_dte_card_payment_policy.sql | 47 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (policy_id) → dte_payment_policies(id) | database/049_dte_card_payment_policy.sql | 48 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (actor_id) → users(id) | database/049_dte_card_payment_policy.sql | 49 | condicional/candidato |
| CREATE | CHECK | sin nombre | expresión omitida; consultar migración | database/049_dte_card_payment_policy.sql | 50 | condicional/candidato |
| CREATE | CHECK | sin nombre | expresión omitida; consultar migración | database/049_dte_card_payment_policy.sql | 51 | condicional/candidato |
