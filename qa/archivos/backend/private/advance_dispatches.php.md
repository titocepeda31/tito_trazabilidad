# backend/private/advance_dispatches.php

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| CAT-159 | P0 | Productos y precios | tabla candidata: products |
| COM-01 | P0 | Compras XML | tabla candidata: products; tabla candidata: receipt_xml_sources |
| COM-02 | P0 | Compras XML | tabla candidata: products; tabla candidata: receipt_xml_sources |
| COM-03 | P0 | Compras XML | tabla candidata: products; tabla candidata: receipt_xml_sources |
| COM-04 | P0 | Compras XML | tabla candidata: products; tabla candidata: receipt_xml_sources |
| COMMISSION-RETURNS | P0 | Comisiones | tabla candidata: sales |
| COT-01 | P0 | Cotizaciones | tabla candidata: serial_reservations |
| COT-02 | P0 | Cotizaciones | tabla candidata: serial_reservations |
| COT-03 | P0 | Cotizaciones | tabla candidata: serial_reservations |
| COT-04 | P0 | Cotizaciones | tabla candidata: serial_reservations |
| COT-06 | P0 | Cotizaciones | tabla candidata: sales |
| COT-123 | P0 | Cotizaciones y pagos | tabla candidata: sales |
| INV-01 | P0 | Inventario | tabla candidata: products; tabla candidata: serial_units |
| INV-02 | P0 | Inventario | tabla candidata: products; tabla candidata: serial_units |
| INV-03 | P0 | Inventario | tabla candidata: products; tabla candidata: serial_units |
| INV-04 | P0 | Inventario | tabla candidata: products; tabla candidata: serial_units |
| POS-01 | P0 | Ventas POS | ruta candidata: POST /sales; tabla candidata: products; tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| POS-02 | P0 | Ventas POS | ruta candidata: POST /sales; tabla candidata: products; tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| POS-03 | P0 | Ventas POS | ruta candidata: POST /sales; tabla candidata: products; tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| POS-04 | P0 | Ventas POS | ruta candidata: POST /sales; tabla candidata: products; tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| POS-05 | P0 | Ventas POS | ruta candidata: POST /sales; tabla candidata: products; tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| SALE-121 | P0 | Ventas e historial diario | tabla candidata: sale_items; tabla candidata: sales |
| DTE-01 | sandbox | Facturación | ruta candidata: POST /dte/documents |
| DTE-02 | sandbox | Facturación | ruta candidata: POST /dte/documents |
| DTE-03 | sandbox | Facturación | ruta candidata: POST /dte/documents |
| DTE-04 | sandbox | Facturación | ruta candidata: POST /dte/documents |
| DTE-05 | sandbox | Facturación | ruta candidata: POST /dte/documents |
| DTE-AUTO-DEV | sandbox | Facturación | tabla candidata: dte_sale_test_attempts; tabla candidata: sales |
| DTE52-SCHEMA-COMMERCIAL | sandbox | Guías | módulo PROJECT_MAP (orientativo); tabla candidata: advance_dispatch_items; tabla candidata: advance_dispatches |
| RT003-REVERSAL-QA | sandbox | Inventario anticipado | tabla candidata: sale_warranty_coverages |
| CAT-01 | P1 | Catálogo | tabla candidata: products |
| CAT-02 | P1 | Catálogo | tabla candidata: products |
| CAT-03 | P1 | Catálogo | tabla candidata: products |
| CAT-04 | P1 | Catálogo | tabla candidata: products |
| COM-COST-117 | P1 | Recepciones y costos | tabla candidata: products; tabla candidata: receipt_xml_sources |
| DASH-01 | P1 | Dashboard | tabla candidata: receipt_xml_sources; tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| DASH-02 | P1 | Dashboard | tabla candidata: receipt_xml_sources; tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| DASH-03 | P1 | Dashboard | tabla candidata: receipt_xml_sources; tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| DASH-04 | P1 | Dashboard | tabla candidata: receipt_xml_sources; tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| DASH-05 | P1 | Dashboard | tabla candidata: receipt_xml_sources; tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| GAR-01 | P1 | Garantías | tabla candidata: sale_warranty_coverages |
| GAR-02 | P1 | Garantías | tabla candidata: sale_warranty_coverages |
| GAR-03 | P1 | Garantías | tabla candidata: sale_warranty_coverages |
| GAR-04 | P1 | Garantías | tabla candidata: sale_warranty_coverages |
| SALE-174 | P1 | Ventas y cuadratura | tabla candidata: sales |
| DTE-UI-165 | UI | Documentos tributarios: navegación | ruta candidata: POST /dte/documents |
