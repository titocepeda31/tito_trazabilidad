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
- [POST /dte/documents](../procesos/dte-post-dte-documents-143.md)
- [POST /dte/payment-policy](../procesos/dte_card_policy-post-dte-payment-policy-55.md)

## Relaciones históricas de migraciones

- dte_card_sale_evidence → dte_payment_policies (database/049_dte_card_payment_policy.sql:48)
- dte_payment_policies → businesses (database/049_dte_card_payment_policy.sql:20)
- dte_payment_policies → users (database/049_dte_card_payment_policy.sql:21)

## Triggers declarados

