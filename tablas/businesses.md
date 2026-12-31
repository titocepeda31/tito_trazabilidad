# businesses

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| businesses | C | backend/private/platform.php | 84 |
| businesses | R | backend/private/cash_register.php | 385 |
| businesses | R | backend/private/cash_register.php | 427 |
| businesses | R | backend/private/cash_register.php | 446 |
| businesses | R | backend/private/cash_register.php | 469 |
| businesses | R | backend/private/cash_register.php | 504 |
| businesses | R | backend/private/cash_register.php | 535 |
| businesses | R | backend/private/cash_register.php | 565 |
| businesses | R | backend/private/cash_register.php | 675 |
| businesses | R | backend/private/cash_register.php | 705 |
| businesses | R | backend/private/organization.php | 43 |
| businesses | R | backend/private/origin_catalog.php | 38 |
| businesses | R | backend/private/pilot_setup.php | 14 |
| businesses | R | backend/private/platform.php | 65 |
| businesses | R | backend/private/platform.php | 119 |
| businesses | R | backend/private/platform.php | 134 |
| businesses | R | backend/private/quote_presentation.php | 29 |
| businesses | R | backend/private/warehouses.php | 284 |
| businesses | R | backend/private/warehouses.php | 301 |
| businesses | R | backend/private/warehouses.php | 319 |
| businesses | R | backend/private/warehouses.php | 375 |
| businesses | R | backend/private/warehouses.php | 459 |
| businesses | R | backend/private/warehouses.php | 523 |
| businesses | R | backend/public/index.php | 198 |
| businesses | U | backend/private/platform.php | 121 |

## Rutas candidatas

- [GET /organization](../procesos/organization-get-organization-41.md)
- [GET /pilot/setup](../procesos/pilot_setup-get-pilot-setup-8.md)
- [GET /platform/businesses](../procesos/platform-get-platform-businesses-60.md)
- [GET /reports/bank-reconciliation](../procesos/bank_reconciliation-get-reports-bank-reconciliation-117.md)
- [GET /reports/monthly-collections](../procesos/monthly_collections-get-reports-monthly-collections-134.md)
- [POST /auth/login](../procesos/index-post-auth-login-181.md)
- [POST /cash/drawers](../procesos/cash_register-post-cash-drawers-365.md)
- [POST /cash/fund-discrepancies](../procesos/cash_register-post-cash-fund-discrepancies-491.md)
- [POST /cash/policy](../procesos/cash_register-post-cash-policy-699.md)
- [POST /cash/sessions/open](../procesos/cash_register-post-cash-sessions-open-551.md)
- [POST /clients/import](../procesos/client_import-post-clients-import-53.md)
- [POST /credit/approvals/mine/{rid}/cancel](../procesos/credit_approvals-post-credit-approvals-mine-rid-cancel-59.md)
- [POST /credit/bank-transfers](../procesos/bank_transfers-post-credit-bank-transfers-234.md)
- [POST /credit/bank-transfers/preview](../procesos/bank_transfers-post-credit-bank-transfers-preview-208.md)
- [POST /credit/cheques](../procesos/credit_cheques-post-credit-cheques-63.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-277.md)
- [POST /currency/operation-preview](../procesos/commercial_prices-post-currency-operation-preview-91.md)
- [POST /currency/product-drafts](../procesos/product_price_drafts-post-currency-product-drafts-88.md)
- [POST /currency/product-drafts/preview](../procesos/product_price_drafts-post-currency-product-drafts-preview-83.md)
- [POST /currency/uf](../procesos/currency_units-post-currency-uf-69.md)
- [POST /currency/uf/sync](../procesos/currency_units-post-currency-uf-sync-56.md)
- [POST /currency/uf/sync-range](../procesos/currency_units-post-currency-uf-sync-range-51.md)
- [POST /dte/config](../procesos/dte-post-dte-config-158.md)
- [POST /dte/documents](../procesos/dte-post-dte-documents-189.md)
- [POST /dte/lab/emit](../procesos/dte_lab-post-dte-lab-emit-126.md)
- [POST /dte/payment-policy](../procesos/dte_card_policy-post-dte-payment-policy-55.md)
- [POST /dte/sandbox/attempts](../procesos/dte_sandbox-post-dte-sandbox-attempts-80.md)
- [POST /dte/tax/products](../procesos/dte_tax-post-dte-tax-products-114.md)
- [POST /incidents](../procesos/qa_incidents-post-incidents-48.md)
- [POST /platform/businesses](../procesos/platform-post-platform-businesses-68.md)
- [POST /products](../procesos/index-post-products-257.md)
- [POST /products/import](../procesos/index-post-products-import-250.md)
- [POST /public/quote/respond](../procesos/quote_mail-post-public-quote-respond-130.md)
- [POST /quotes](../procesos/quotes-post-quotes-333.md)
- [POST /quotes/commercial-preview](../procesos/quote_commercial-post-quotes-commercial-preview-90.md)
- [POST /quotes/followups](../procesos/quote_manual_agenda-post-quotes-followups-45.md)
- [POST /receipts](../procesos/receipts-post-receipts-76.md)
- [POST /receipts/xml/supplier](../procesos/receipt_xml-post-receipts-xml-supplier-149.md)
- [POST /reports/bank-reconciliation/card-settlement](../procesos/bank_card_settlements-post-reports-bank-reconciliation-card-settlement-34.md)
- [POST /reports/bank-reconciliation/card-settlement-reverse](../procesos/bank_card_settlements-post-reports-bank-reconciliation-card-settlement-reverse-55.md)
- [POST /reports/bank-reconciliation/entries](../procesos/bank_reconciliation-post-reports-bank-reconciliation-entries-122.md)
- [POST /reports/bank-reconciliation/match](../procesos/bank_reconciliation-post-reports-bank-reconciliation-match-135.md)
- [POST /reports/bank-reconciliation/reverse](../procesos/bank_reconciliation-post-reports-bank-reconciliation-reverse-151.md)
- [POST /reports/monthly-collections/close](../procesos/monthly_closures-post-reports-monthly-collections-close-33.md)
- [POST /reports/monthly-collections/reopen](../procesos/monthly_closures-post-reports-monthly-collections-reopen-53.md)
- [POST /reports/product-families](../procesos/product_families-post-reports-product-families-40.md)
- [POST /sales](../procesos/index-post-sales-326.md)
- [POST /sales/clients](../procesos/pos_clients-post-sales-clients-24.md)
- [POST /sales/commercial-preview](../procesos/direct_commercial_sales-post-sales-commercial-preview-101.md)
- [POST /sales/delegated-discount-approve](../procesos/delegated_permissions-post-sales-delegated-discount-approve-86.md)
- [POST /sales/discount-approve](../procesos/discount_approvals-post-sales-discount-approve-87.md)
- [POST /sales/discount-requests](../procesos/remote_discount_requests-post-sales-discount-requests-158.md)
- [POST /sales/reservations](../procesos/reservations-post-sales-reservations-88.md)
- [POST /serials/opening](../procesos/serial_opening-post-serials-opening-34.md)
- [POST /service/cases](../procesos/service_cases-post-service-cases-286.md)
- [POST /service/free-exchanges](../procesos/service_cases-post-service-free-exchanges-177.md)
- [POST /service/replacements](../procesos/service_cases-post-service-replacements-226.md)
- [POST /service/warranties](../procesos/service_cases-post-service-warranties-261.md)
- [POST /settings/mail](../procesos/company_mail-post-settings-mail-94.md)
- [POST /settings/mail/enable](../procesos/company_mail-post-settings-mail-enable-126.md)
- [POST /settings/mail/test](../procesos/company_mail-post-settings-mail-test-110.md)
- [POST /stock/adjust](../procesos/index-post-stock-adjust-522.md)
- [POST /stock/adjust-by-location](../procesos/pilot_completion-post-stock-adjust-by-location-49.md)
- [POST /warehouse-transfers](../procesos/warehouses-post-warehouse-transfers-588.md)
- [POST /warehouses](../procesos/warehouses-post-warehouses-448.md)
- [POST /warranties/policies](../procesos/warranties-post-warranties-policies-137.md)

## Relaciones históricas de migraciones

- access_role_events → businesses (database/004_access_roles.sql:40)
- access_roles → businesses (database/004_access_roles.sql:12)
- access_user_branch_scopes → businesses (database/005_user_branches.sql:8)
- advance_dispatches → businesses (database/101_advance_dispatches.sql:30)
- advance_reversal_plans → businesses (database/103_advance_reversal_plans.sql:17)
- advance_warranty_terms → businesses (database/102_advance_dispatch_warranties.sql:22)
- bank_card_settlement_lines → businesses (database/048_bank_card_settlements.sql:44)
- bank_card_settlements → businesses (database/048_bank_card_settlements.sql:26)
- bank_reconciliation_matches → businesses (database/047_bank_reconciliation.sql:48)
- bank_statement_entries → businesses (database/047_bank_reconciliation.sql:18)
- bank_transfer_allocations → businesses (database/100_bank_transfer_receipts.sql:70)
- bank_transfer_batches → businesses (database/100_bank_transfer_receipts.sql:47)
- bank_transfer_receipts → businesses (database/100_bank_transfer_receipts.sql:28)
- bank_transfer_sale_references → businesses (database/100_bank_transfer_receipts.sql:87)
- branches → businesses (database/001_organization.sql:27)
- brands → businesses (database/007_origin_catalog.sql:25)
- business_access_events → businesses (database/003_business_access.sql:18)
- business_access_state → businesses (database/003_business_access.sql:9)
- business_currency_settings → businesses (database/038_currency_units.sql:9)
- business_profiles → businesses (database/001_organization.sql:12)
- business_uf_rates → businesses (database/038_currency_units.sql:21)
- cash_closure_rectifications → businesses (database/116_cash_closure_rectifications.sql:17)
- cash_drawer_fund_history → businesses (database/085_cash_drawer_fund_history.sql:15)
- cash_fund_discrepancies → businesses (database/108_cash_fund_discrepancies.sql:23)
- client_import_batches → businesses (database/035_client_import_batches.sql:17)
- company_mail_settings → businesses (database/107_company_mail_settings.sql:16)
- credit_cheque_collections → businesses (database/099_credit_cheque_collections.sql:13)
- credit_cheque_events → businesses (database/098_credit_cheques.sql:41)
- credit_cheques → businesses (database/098_credit_cheques.sql:20)
- credit_initial_payment_lines → businesses (database/096_credit_initial_payment_lines.sql:12)
- credit_installment_plans → businesses (database/091_credit_installment_plans.sql:15)
- credit_refund_payment_links → businesses (database/097_credit_refund_payment_links.sql:11)
- credit_sale_approvals → businesses (database/092_credit_sale_approvals.sql:24)
- credit_uf_accounts → businesses (database/045_credit_uf_ledger.sql:16)
- credit_uf_payment_snapshots → businesses (database/045_credit_uf_ledger.sql:37)
- dte_attempt_reviews → businesses (database/073_dte_attempt_reviews.sql:21)
- dte_card_sale_evidence → businesses (database/049_dte_card_payment_policy.sql:46)
- dte_commercial_attempts → businesses (database/061_dte_commercial_attempts.sql:32)
- dte_commercial_mail → businesses (database/071_dte_commercial_mail.sql:22)
- dte_commercial_queries → businesses (database/063_dte_commercial_queries.sql:14)
- dte_commercial_reconciliations → businesses (database/062_dte_commercial_reconciliations.sql:17)
- dte_config_versions → businesses (database/036_dte_drafts.sql:17)
- dte_credit_note_discards → businesses (database/056_dte_credit_note_discards.sql:27)
- dte_credit_note_drafts → businesses (database/053_dte_credit_note_drafts.sql:19)
- dte_debit_note_discards → businesses (database/057_dte_debit_note_drafts.sql:37)
- dte_debit_note_drafts → businesses (database/057_dte_debit_note_drafts.sql:18)
- dte_dispatch_guide_drafts → businesses (database/058_dte_dispatch_guide_drafts.sql:26)
- dte_documents → businesses (database/036_dte_drafts.sql:43)
- dte_external_credit_notes → businesses (database/055_dte_external_credit_notes.sql:27)
- dte_guide_attempts → businesses (database/069_dte_guide_attempts.sql:29)
- dte_guide_queries → businesses (database/070_dte_guide_recovery.sql:28)
- dte_guide_reconciliations → businesses (database/070_dte_guide_recovery.sql:12)
- dte_lab_attempts → businesses (database/072_dte_lab.sql:31)
- dte_lab_queries → businesses (database/072_dte_lab.sql:44)
- dte_nc_attempts → businesses (database/064_dte_nc_attempts.sql:27)
- dte_nc_queries → businesses (database/066_dte_nc_queries.sql:13)
- dte_nc_reconciliations → businesses (database/065_dte_nc_reconciliations.sql:17)
- dte_nd_attempts → businesses (database/067_dte_nd_attempts.sql:27)
- dte_nd_queries → businesses (database/068_dte_nd_recovery.sql:28)
- dte_nd_reconciliations → businesses (database/068_dte_nd_recovery.sql:12)
- dte_original_documents → businesses (database/052_dte_original_documents.sql:33)
- dte_original_verifications → businesses (database/054_dte_original_verifications.sql:20)
- dte_payment_policies → businesses (database/049_dte_card_payment_policy.sql:20)
- dte_retry_decisions → businesses (database/076_dte_retry_requests.sql:35)
- dte_retry_requests → businesses (database/076_dte_retry_requests.sql:19)
- dte_review_associations → businesses (database/075_dte_review_associations.sql:22)
- dte_review_folio_checks → businesses (database/074_dte_review_folio_checks.sql:19)
- dte_sale_test_attempts → businesses (database/080_dte_sale_test.sql:36)
- dte_sandbox_attempts → businesses (database/050_dte_sandbox_attempts.sql:24)
- dte_sandbox_files → businesses (database/059_dte_sandbox_files.sql:15)
- dte_sandbox_mail → businesses (database/060_dte_sandbox_mail.sql:19)
- dte_sandbox_queries → businesses (database/051_dte_sandbox_queries.sql:13)
- dte_tax_reviews → businesses (database/037_dte_tax_reviews.sql:40)
- manufacturers → businesses (database/007_origin_catalog.sql:14)
- monthly_collection_closures → businesses (database/046_monthly_collection_closures.sql:17)
- monthly_collection_reopenings → businesses (database/046_monthly_collection_closures.sql:31)
- password_reset_tokens → businesses (database/113_password_reset_tokens.sql:20)
- platform_business_creations → businesses (database/002_platform.sql:13)
- pos_client_requests → businesses (database/089_pos_client_requests.sql:14)
- product_categories → businesses (database/105_product_categories.sql:13)
- product_commercial_prices → businesses (database/040_product_commercial_prices.sql:23)
- product_origins → businesses (database/007_origin_catalog.sql:53)
- product_price_drafts → businesses (database/039_product_price_drafts.sql:24)
- product_tax_versions → businesses (database/037_dte_tax_reviews.sql:19)
- qa_incident_events → businesses (database/078_qa_incidents.sql:38)
- qa_incidents → businesses (database/078_qa_incidents.sql:22)
- quote_advance_uf_snapshots → businesses (database/044_quote_advance_uf_snapshots.sql:17)
- quote_commercial_versions → businesses (database/041_quote_commercial_versions.sql:21)
- quote_mail_deliveries → businesses (database/106_quote_mail_response.sql:24)
- receipt_cost_snapshots → businesses (database/111_receipt_cost_snapshots.sql:15)
- receipt_supplier_codes → businesses (database/079_receipt_xml.sql:26)
- receipt_warehouse_snapshots → businesses (database/010_receipt_warehouses.sql:13)
- receipt_xml_sources → businesses (database/079_receipt_xml.sql:16)
- return_operation_requests → businesses (database/109_return_authorizations.sql:49)
- return_permission_changes → businesses (database/109_return_authorizations.sql:25)
- return_staff_permissions → businesses (database/109_return_authorizations.sql:13)
- sale_commercial_snapshots → businesses (database/042_sale_commercial_snapshots.sql:21)
- sale_commission_snapshots → businesses (database/087_sale_commission_snapshots.sql:16)
- sale_payment_lines → businesses (database/093_sale_payment_lines.sql:17)
- sale_refund_lines → businesses (database/095_mixed_sale_refund_lines.sql:14)
- seller_commission_history → businesses (database/086_seller_commission_history.sql:15)
- serial_product_controls → businesses (database/009_serial_units.sql:9)
- serial_reservations → businesses (database/012_serial_reservations.sql:12)
- serial_sale_snapshots → businesses (database/011_serial_sales.sql:11)
- suppliers → businesses (database/007_origin_catalog.sql:42)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

Sin declaraciones de columnas/restricciones identificadas; consultar migraciones y esquema autorizado.
