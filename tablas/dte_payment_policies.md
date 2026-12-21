# dte_payment_policies

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| dte_payment_policies | C | backend/private/dte_card_policy.php | 65 |
| dte_payment_policies | R | backend/private/dte_card_policy.php | 12 |
| dte_payment_policies | R | backend/private/dte_card_policy.php | 15 |
| dte_payment_policies | R | backend/private/dte_card_policy.php | 31 |
| dte_payment_policies | R | backend/private/dte_card_policy.php | 63 |

## Rutas candidatas

- [GET /dte/payment-policy](../procesos/dte_card_policy-get-dte-payment-policy-51.md)
- [POST /dte/documents](../procesos/dte-post-dte-documents-189.md)
- [POST /dte/payment-policy](../procesos/dte_card_policy-post-dte-payment-policy-55.md)

## Relaciones históricas de migraciones

- dte_card_sale_evidence → dte_payment_policies (database/049_dte_card_payment_policy.sql:48)
- dte_payment_policies → businesses (database/049_dte_card_payment_policy.sql:20)
- dte_payment_policies → users (database/049_dte_card_payment_policy.sql:21)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/049_dte_card_payment_policy.sql | 4 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/049_dte_card_payment_policy.sql | 4 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/049_dte_card_payment_policy.sql | 5 | condicional/candidato |
| CREATE | COLUMN | effective_on | DATE; NOT NULL | database/049_dte_card_payment_policy.sql | 6 | condicional/candidato |
| CREATE | COLUMN | invoices_enabled | TINYINT(1); NOT NULL | database/049_dte_card_payment_policy.sql | 7 | condicional/candidato |
| CREATE | COLUMN | receipts_enabled | TINYINT(1); NOT NULL | database/049_dte_card_payment_policy.sql | 8 | condicional/candidato |
| CREATE | COLUMN | card_provider | ENUM(valores omitidos); NOT NULL | database/049_dte_card_payment_policy.sql | 9 | condicional/candidato |
| CREATE | COLUMN | other_provider | VARCHAR(80); NULL | database/049_dte_card_payment_policy.sql | 10 | condicional/candidato |
| CREATE | COLUMN | sii_receipt_model | ENUM(valores omitidos); NOT NULL | database/049_dte_card_payment_policy.sql | 11 | condicional/candidato |
| CREATE | COLUMN | card_receipt_issuer | ENUM(valores omitidos); NOT NULL | database/049_dte_card_payment_policy.sql | 12 | condicional/candidato |
| CREATE | COLUMN | evidence_reference | VARCHAR(250); NOT NULL | database/049_dte_card_payment_policy.sql | 13 | condicional/candidato |
| CREATE | COLUMN | actor_id | BIGINT UNSIGNED; NOT NULL | database/049_dte_card_payment_policy.sql | 14 | condicional/candidato |
| CREATE | COLUMN | request_id | CHAR(36); NOT NULL | database/049_dte_card_payment_policy.sql | 15 | condicional/candidato |
| CREATE | COLUMN | payload_hash | CHAR(64); NOT NULL | database/049_dte_card_payment_policy.sql | 16 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/049_dte_card_payment_policy.sql | 17 | condicional/candidato |
| CREATE | UNIQUE | uq_dte_payment_policy_request | (business_id, request_id) | database/049_dte_card_payment_policy.sql | 18 | condicional/candidato |
| CREATE | KEY | idx_dte_payment_policy_date | (business_id, effective_on, id) | database/049_dte_card_payment_policy.sql | 19 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/049_dte_card_payment_policy.sql | 20 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (actor_id) → users(id) | database/049_dte_card_payment_policy.sql | 21 | condicional/candidato |
| CREATE | CHECK | sin nombre | expresión omitida; consultar migración | database/049_dte_card_payment_policy.sql | 22 | condicional/candidato |
