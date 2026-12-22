# Facturación electrónica y proveedor DTE
Fuentes main 2026-12-19: backend/private/dte.php, dte_tax.php, dte_sale_issue.php, dte_commercial_emission.php, dte_commercial_reconciliation.php, dte_commercial_recovery.php, dte_originals.php, dte_provider_preview.php, dte_registry.php, dte_commercial_files.php, dte_commercial_mail.php. Ficha parcial. Separar main del PR39.
## Flujo
Venta → preparación DTE → borrador → revisión tributaria → preview proveedor → intento de emisión → conciliación → original registrado → XML/PDF y correo. Alternativa: importar XML externo y registrar original sin emitir otra venta.
## API y tablas
R lectura, C inserción, U actualización. Rutas relativas al grupo Slim. Agrupación por archivo, no atribuir todas las tablas a cada ruta.
| Rutas | Tablas principales |
|---|---|
| GET/POST /dte/config; POST /dte/sandbox/check | dte_config_versions R/C; business_profiles R; probe OpenFactura desarrollo |
| GET /dte/documents; GET /dte/documents/{id}; POST /dte/documents; POST /dte/documents/{id}/discard | dte_documents R/C/U; sales, sale_items, products, sale_commercial_snapshots, habitual_clients, credit_accounts, credit_payments, credit_refunds, customer_returns, credit_adjustments, business_uf_rates R mediante helpers |
| GET/POST /dte/tax/products | product_tax_versions R/C; products R |
| GET /dte/documents/{id}/tax; POST /dte/documents/{id}/tax/preview; POST /dte/documents/{id}/tax/review | dte_documents, product_tax_versions R; dte_tax_reviews R/C |
| GET /sales/{id}/dte-preparation | sales, credit_accounts, dte_documents R |
| POST /dte/documents/{id}/provider-preview | dte_tax_reviews, dte_documents R; sin transmisión |
| GET /sales/{id}/dte-emission; POST /dte/documents/{id}/emit | dte_commercial_attempts R/C/U; dte_original_documents, dte_commercial_reconciliations, sales, dte_documents, dte_tax_reviews R |
| POST /dte/commercial-attempts/{id}/reconcile | dte_commercial_attempts, dte_commercial_reconciliations, dte_original_documents, dte_documents, dte_tax_reviews, dte_card_sale_evidence R; dte_original_documents, dte_commercial_reconciliations C |
| GET/POST /dte/commercial-attempts/{id}/queries | dte_commercial_attempts R/U; dte_commercial_queries R/C; dte_original_documents R |
| POST /dte/documents/{id}/external-xml-preview; POST /dte/documents/{id}/register-original; GET /dte/originals; GET /dte/originals/{id} | dte_original_documents R/C; dte_tax_reviews, dte_documents, dte_card_sale_evidence R |
| GET /dte/sales-review; GET /dte/registry | registro de originales, borradores, intentos y conciliaciones NC/ND/guías; ventas y créditos R |
| GET /dte/provider/files/{kind:xml\|pdf} | consulta proveedor; no SQL directo identificado |
| GET /dte/commercial-mail/{type}/{folio}; POST misma ruta /preview; POST misma ruta /send | dte_commercial_mail R/C/U; intentos, conciliaciones, ventas y clientes R |
## Proveedor y límites
Main: OpenFactura aparece explícitamente en probe, reconciliación y archivos. Credencial de desarrollo TITO_OPENFACTURA_DEV_KEY_<empresa> en servidor; no publicar valores. dteCommercialEmissionEnabled y dteCommercialMailEnabled retornan false. Preview declara transmission_enabled=false.
PR39 (rama rt003-despacho-parcial-qa): docs/proveedor-dte.md indica TITO_DTE_PROVIDER, valor por defecto openfactura si no definida, único adaptador instalado, vacío/desconocido HTTP 503, selección global por instancia y credenciales por empresa. No afirmar integrado en main. No habilita emisión. Facturador TitUp no se selecciona ni intercambia archivos. Para incorporar proveedor: implementar contrato, traducir payload/respuestas, aislar credenciales, validar sandbox, asociar intentos históricos a proveedor y conciliar pendientes antes de cambiar configuración. Mantener ventas, caja, inventario e interfaz independientes. Persistencia histórica aún contiene referencias explícitas a OpenFactura; revisar antes de migrar.
## Otros subprocesos
NC y guías documentados en fichas 09/10. index.php confirma archivo real dte_external_credit_notes.php (corregir ruta pendiente ficha 09), además de dte_nc_discards.php, dte_debit_notes.php, dte_nd_emission/reconciliation/recovery.php, sandbox, verificaciones, revisión de intentos, asociación y reintentos. Desglose de estos archivos pendiente.
## QA
Configuración, credenciales aisladas, impuestos, boleta/factura, XML externo, folio duplicado, idempotencia, rechazo, timeout, recuperación, conciliación, archivos, correo, cambio de proveedor y aislamiento. No ejecutar emisión real. No se verificó servidor ni se ejecutaron pruebas nuevas. No cambios operativos.
