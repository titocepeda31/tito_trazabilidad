# habitual_clients

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| habitual_clients | C | backend/private/client_import.php | 63 |
| habitual_clients | C | backend/private/habitual_credit.php | 199 |
| habitual_clients | C | backend/private/habitual_credit.php | 232 |
| habitual_clients | C | backend/private/pos_clients.php | 37 |
| habitual_clients | R | backend/private/bank_transfers.php | 183 |
| habitual_clients | R | backend/private/bank_transfers.php | 242 |
| habitual_clients | R | backend/private/client_commercial_summary.php | 60 |
| habitual_clients | R | backend/private/client_import.php | 16 |
| habitual_clients | R | backend/private/client_import.php | 17 |
| habitual_clients | R | backend/private/credit_operations.php | 241 |
| habitual_clients | R | backend/private/dashboard_operations.php | 27 |
| habitual_clients | R | backend/private/dashboard_operations.php | 37 |
| habitual_clients | R | backend/private/dte.php | 99 |
| habitual_clients | R | backend/private/dte_commercial_mail.php | 43 |
| habitual_clients | R | backend/private/dte_dispatch_guides.php | 40 |
| habitual_clients | R | backend/private/habitual_credit.php | 58 |
| habitual_clients | R | backend/private/habitual_credit.php | 76 |
| habitual_clients | R | backend/private/habitual_credit.php | 119 |
| habitual_clients | R | backend/private/habitual_credit.php | 121 |
| habitual_clients | R | backend/private/habitual_credit.php | 133 |
| habitual_clients | R | backend/private/habitual_credit.php | 209 |
| habitual_clients | R | backend/private/habitual_credit.php | 216 |
| habitual_clients | R | backend/private/habitual_credit.php | 246 |
| habitual_clients | R | backend/private/habitual_credit.php | 305 |
| habitual_clients | R | backend/private/monthly_collections.php | 35 |
| habitual_clients | R | backend/private/pilot_setup.php | 35 |
| habitual_clients | R | backend/private/pos_clients.php | 21 |
| habitual_clients | R | backend/private/pos_clients.php | 33 |
| habitual_clients | R | backend/private/quote_mail.php | 35 |
| habitual_clients | R | backend/private/quote_mail.php | 41 |
| habitual_clients | R | backend/private/quote_manual_agenda.php | 41 |
| habitual_clients | R | backend/private/quote_manual_agenda.php | 58 |
| habitual_clients | R | backend/private/quotes.php | 134 |
| habitual_clients | R | backend/private/quotes.php | 174 |
| habitual_clients | R | backend/private/quotes.php | 264 |
| habitual_clients | R | backend/private/quotes.php | 372 |
| habitual_clients | R | backend/private/quotes.php | 441 |
| habitual_clients | R | backend/private/quotes.php | 495 |
| habitual_clients | R | backend/private/quotes.php | 520 |
| habitual_clients | R | backend/private/quotes.php | 708 |
| habitual_clients | R | backend/private/reservations.php | 106 |
| habitual_clients | R | backend/private/serials.php | 107 |
| habitual_clients | R | backend/private/service_cases.php | 31 |
| habitual_clients | R | backend/private/service_cases.php | 62 |
| habitual_clients | R | backend/private/service_cases.php | 75 |
| habitual_clients | R | backend/private/service_cases.php | 259 |
| habitual_clients | R | backend/private/service_cases.php | 279 |
| habitual_clients | R | backend/private/service_cases.php | 283 |
| habitual_clients | R | backend/private/traceability.php | 76 |
| habitual_clients | R | backend/private/warranties.php | 107 |
| habitual_clients | R | backend/public/index.php | 430 |
| habitual_clients | U | backend/private/habitual_credit.php | 207 |
| habitual_clients | U | backend/private/habitual_credit.php | 244 |

## Rutas candidatas

- [GET /clients](../procesos/habitual_credit-get-clients-214.md)
- [GET /clients/commercial](../procesos/habitual_credit-get-clients-commercial-108.md)
- [GET /credit/accounts](../procesos/habitual_credit-get-credit-accounts-251.md)
- [GET /credit/adjustments](../procesos/credit_operations-get-credit-adjustments-239.md)
- [GET /credit/alerts](../procesos/management_dashboard-get-credit-alerts-64.md)
- [GET /pilot/setup](../procesos/pilot_setup-get-pilot-setup-8.md)
- [GET /quotes/agenda](../procesos/quotes-get-quotes-agenda-148.md)
- [GET /quotes/clients](../procesos/quotes-get-quotes-clients-259.md)
- [GET /quotes/followups/quotes](../procesos/quote_manual_agenda-get-quotes-followups-quotes-38.md)
- [GET /reports/financial-summary](../procesos/credit_operations-get-reports-financial-summary-245.md)
- [GET /reports/management-dashboard](../procesos/management_dashboard-get-reports-management-dashboard-82.md)
- [GET /reports/management-operations](../procesos/management_dashboard-get-reports-management-operations-74.md)
- [GET /sales/clients/by-rut](../procesos/pos_clients-get-sales-clients-by-rut-18.md)
- [GET /sales/serial-clients](../procesos/serials-get-sales-serial-clients-103.md)
- [GET /service/cases](../procesos/service_cases-get-service-cases-275.md)
- [GET /service/equipment](../procesos/service_cases-get-service-equipment-255.md)
- [GET /service/free-exchanges](../procesos/service_cases-get-service-free-exchanges-165.md)
- [GET /service/repair-warranties](../procesos/service_cases-get-service-repair-warranties-248.md)
- [GET /service/replacements](../procesos/service_cases-get-service-replacements-213.md)
- [GET /warranties/coverages](../procesos/warranties-get-warranties-coverages-152.md)
- [GET /warranties/replacements](../procesos/replacement_warranties-get-warranties-replacements-20.md)
- [POST /clients](../procesos/habitual_credit-post-clients-224.md)
- [POST /clients/commercial](../procesos/habitual_credit-post-clients-commercial-196.md)
- [POST /clients/import](../procesos/client_import-post-clients-import-53.md)
- [POST /clients/import/preview](../procesos/client_import-post-clients-import-preview-41.md)
- [POST /credit/bank-transfers](../procesos/bank_transfers-post-credit-bank-transfers-234.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-277.md)
- [POST /dte/documents](../procesos/dte-post-dte-documents-189.md)
- [POST /public/quote/preview](../procesos/quote_mail-post-public-quote-preview-122.md)
- [POST /public/quote/respond](../procesos/quote_mail-post-public-quote-respond-130.md)
- [POST /quotes](../procesos/quotes-post-quotes-324.md)
- [POST /quotes/followups](../procesos/quote_manual_agenda-post-quotes-followups-45.md)
- [POST /reports/monthly-collections/close](../procesos/monthly_closures-post-reports-monthly-collections-close-33.md)
- [POST /sales](../procesos/index-post-sales-325.md)
- [POST /sales/clients](../procesos/pos_clients-post-sales-clients-24.md)
- [POST /sales/reservations](../procesos/reservations-post-sales-reservations-88.md)

## Relaciones históricas de migraciones

- bank_transfer_receipts → habitual_clients (database/100_bank_transfer_receipts.sql:31)
- credit_cheques → habitual_clients (database/098_credit_cheques.sql:22)
- credit_sale_approvals → habitual_clients (database/092_credit_sale_approvals.sql:26)
- pos_client_requests → habitual_clients (database/089_pos_client_requests.sql:18)
- quote_advance_movements → habitual_clients (database/025_quote_advances.sql:20)
- quote_followups → habitual_clients (database/023_quote_followups.sql:28)
- service_cases → habitual_clients (database/026_service_cases.sql:48)
- unit_warranties → habitual_clients (database/026_service_cases.sql:21)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| ADD | COLUMN | client_type | VARCHAR(12); NULL | database/015_commercial_clients.sql | 4 | condicional/candidato |
| ADD | COLUMN | rut | VARCHAR(16); NULL | database/015_commercial_clients.sql | 5 | condicional/candidato |
| ADD | COLUMN | business_activity | VARCHAR(150); NULL | database/015_commercial_clients.sql | 6 | condicional/candidato |
| ADD | COLUMN | address | VARCHAR(200); NULL | database/015_commercial_clients.sql | 7 | condicional/candidato |
| ADD | COLUMN | commune | VARCHAR(100); NULL | database/015_commercial_clients.sql | 8 | condicional/candidato |
| ADD | COLUMN | contact_name | VARCHAR(150); NULL | database/015_commercial_clients.sql | 9 | condicional/candidato |
| ADD | COLUMN | billing_email | VARCHAR(254); NULL | database/015_commercial_clients.sql | 10 | condicional/candidato |
| CREATE | UNIQUE | uq_habitual_clients_business_rut | (business_id, rut) | database/015_commercial_clients.sql | 11 | condicional/candidato |
