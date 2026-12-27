# backend/private/dte_tax.php

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| CAT-159 | P0 | Productos y precios | ruta candidata: POST /products; tabla candidata: products |
| COM-01 | P0 | Compras XML | tabla candidata: products |
| COM-02 | P0 | Compras XML | tabla candidata: products |
| COM-03 | P0 | Compras XML | tabla candidata: products |
| COM-04 | P0 | Compras XML | tabla candidata: products |
| INV-01 | P0 | Inventario | tabla candidata: products |
| INV-02 | P0 | Inventario | tabla candidata: products |
| INV-03 | P0 | Inventario | tabla candidata: products |
| INV-04 | P0 | Inventario | tabla candidata: products |
| POS-01 | P0 | Ventas POS | tabla candidata: products |
| POS-02 | P0 | Ventas POS | tabla candidata: products |
| POS-03 | P0 | Ventas POS | tabla candidata: products |
| POS-04 | P0 | Ventas POS | tabla candidata: products |
| POS-05 | P0 | Ventas POS | tabla candidata: products |
| DTE-01 | sandbox | Facturación | tabla candidata: dte_documents; tabla candidata: dte_tax_reviews |
| DTE-02 | sandbox | Facturación | tabla candidata: dte_documents; tabla candidata: dte_tax_reviews |
| DTE-03 | sandbox | Facturación | tabla candidata: dte_documents; tabla candidata: dte_tax_reviews |
| DTE-04 | sandbox | Facturación | tabla candidata: dte_documents; tabla candidata: dte_tax_reviews |
| DTE-05 | sandbox | Facturación | tabla candidata: dte_documents; tabla candidata: dte_tax_reviews |
| CAT-01 | P1 | Catálogo | ruta candidata: POST /products; tabla candidata: products |
| CAT-02 | P1 | Catálogo | ruta candidata: POST /products; tabla candidata: products |
| CAT-03 | P1 | Catálogo | ruta candidata: POST /products; tabla candidata: products |
| CAT-04 | P1 | Catálogo | ruta candidata: POST /products; tabla candidata: products |
| COM-COST-117 | P1 | Recepciones y costos | tabla candidata: products |
| DTE-UI-165 | UI | Documentos tributarios: navegación | ruta candidata: GET /dte/tax/products; ruta candidata: POST /dte/tax/products; tabla candidata: dte_documents |
| UI-HEADER-145 | UI | Identidad de sesión y cabecera | ruta candidata: POST /products |
