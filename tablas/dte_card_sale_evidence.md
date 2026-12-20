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

