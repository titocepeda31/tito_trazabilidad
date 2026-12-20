# POST /dte/documents

backend/private/dte.php:143

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

## Directo

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| dte_documents | C | backend/private/dte.php | 155 |
| dte_documents | R | backend/private/dte.php | 149 |
| dte_documents | R | backend/private/dte.php | 152 |

## Funciones llamadas (aproximación transitiva)

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| advance_dispatches | R | backend/private/advance_dispatches.php | 18 |
| advance_reversal_executions | R | backend/private/advance_reversals.php | 92 |
| business_profiles | R | backend/private/dte.php | 16 |
| business_uf_rates | R | backend/private/dte.php | 35 |
| businesses | R | backend/private/origin_catalog.php | 38 |
| credit_accounts | R | backend/private/dte.php | 54 |
| credit_accounts | R | backend/private/dte.php | 71 |
| credit_adjustments | R | backend/private/dte.php | 71 |
| credit_initial_payment_lines | R | backend/private/credit_mixed_initial.php | 37 |
| credit_payments | R | backend/private/credit_mixed_initial.php | 37 |
| credit_payments | R | backend/private/dte.php | 68 |
| credit_refunds | R | backend/private/dte.php | 68 |
| credit_uf_accounts | R | backend/private/credit_uf.php | 32 |
| customer_returns | R | backend/private/dte.php | 71 |
| dte_card_sale_evidence | R | backend/private/dte_card_policy.php | 31 |
| dte_commercial_attempts | R | backend/private/dte_commercial_emission.php | 18 |
| dte_config_versions | R | backend/private/dte.php | 12 |
| dte_original_documents | R | backend/private/dte_originals.php | 13 |
| dte_original_verifications | R | backend/private/dte_original_verifications.php | 13 |
| dte_payment_policies | R | backend/private/dte_card_policy.php | 12 |
| dte_payment_policies | R | backend/private/dte_card_policy.php | 31 |
| habitual_clients | R | backend/private/dte.php | 54 |
| products | R | backend/private/dte.php | 84 |
| sale_commercial_snapshots | R | backend/private/dte.php | 25 |
| sale_items | R | backend/private/dte.php | 84 |
| sale_payment_lines | R | backend/private/mixed_payments.php | 67 |
| sales | R | backend/private/dte.php | 54 |
| serial_reservations | R | backend/private/advance_reservations.php | 73 |
| serial_sale_reversals | R | backend/private/serials.php | 80 |
| serial_sale_units | R | backend/private/serials.php | 80 |
| serial_units | R | backend/private/serials.php | 80 |
