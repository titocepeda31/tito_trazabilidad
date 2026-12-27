# backend/private/credit_sale_documents.php

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| ACC-03 | P0 | Accesos | ruta candidata: GET /reports/financial-movements |
| ACC-04 | P0 | Accesos | ruta candidata: GET /reports/financial-movements |
| CRE-02 | P0 | Créditos | ruta candidata: GET /reports/financial-movements |
| RT014-01 | P0 | Transferencias múltiples | ruta candidata: GET /reports/financial-movements |
| SALE-121 | P0 | Ventas e historial diario | ruta candidata: GET /reports/financial-movements; tabla candidata: dte_original_documents |
| DTE-01 | sandbox | Facturación | tabla candidata: dte_documents; tabla candidata: dte_original_documents |
| DTE-02 | sandbox | Facturación | tabla candidata: dte_documents; tabla candidata: dte_original_documents |
| DTE-03 | sandbox | Facturación | tabla candidata: dte_documents; tabla candidata: dte_original_documents |
| DTE-04 | sandbox | Facturación | tabla candidata: dte_documents; tabla candidata: dte_original_documents |
| DTE-05 | sandbox | Facturación | tabla candidata: dte_documents; tabla candidata: dte_original_documents |
| DTE-AUTO-DEV | sandbox | Facturación | tabla candidata: dte_sale_test_attempts |
| DASH-05 | P1 | Dashboard | ruta candidata: GET /reports/financial-movements |
| DTE-UI-165 | UI | Documentos tributarios: navegación | tabla candidata: dte_documents |
