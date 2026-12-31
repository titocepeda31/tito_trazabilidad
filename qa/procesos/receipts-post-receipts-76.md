# POST /receipts

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| CAT-159 | P0 | Productos y precios | tabla candidata: product_commercial_prices; tabla candidata: products; tabla candidata: warehouse_stocks |
| COM-01 | P0 | Compras XML | ruta matriz QA; tabla candidata: goods_receipt_items; tabla candidata: goods_receipts; tabla candidata: products; tabla candidata: receipt_xml_sources |
| COM-02 | P0 | Compras XML | ruta matriz QA; tabla candidata: goods_receipt_items; tabla candidata: goods_receipts; tabla candidata: products; tabla candidata: receipt_xml_sources |
| COM-03 | P0 | Compras XML | ruta matriz QA; tabla candidata: goods_receipt_items; tabla candidata: goods_receipts; tabla candidata: products; tabla candidata: receipt_xml_sources |
| COM-04 | P0 | Compras XML | ruta matriz QA; tabla candidata: goods_receipt_items; tabla candidata: goods_receipts; tabla candidata: products; tabla candidata: receipt_xml_sources |
| COMMISSION-RETURNS | P0 | Comisiones | tabla candidata: advance_reversal_executions |
| COT-01 | P0 | Cotizaciones | tabla candidata: serial_reservations |
| COT-02 | P0 | Cotizaciones | tabla candidata: serial_reservations |
| COT-03 | P0 | Cotizaciones | tabla candidata: serial_reservations |
| COT-04 | P0 | Cotizaciones | tabla candidata: serial_reservations |
| COT-06 | P0 | Cotizaciones | tabla candidata: warehouse_stocks |
| INV-01 | P0 | Inventario | tabla candidata: products; tabla candidata: serial_units; tabla candidata: warehouse_stocks |
| INV-02 | P0 | Inventario | tabla candidata: products; tabla candidata: serial_units; tabla candidata: warehouse_stocks |
| INV-03 | P0 | Inventario | tabla candidata: products; tabla candidata: serial_units; tabla candidata: warehouse_stocks |
| INV-04 | P0 | Inventario | tabla candidata: products; tabla candidata: serial_units; tabla candidata: warehouse_stocks |
| POS-01 | P0 | Ventas POS | tabla candidata: products; tabla candidata: serial_units; tabla candidata: warehouse_stocks |
| POS-02 | P0 | Ventas POS | tabla candidata: products; tabla candidata: serial_units; tabla candidata: warehouse_stocks |
| POS-03 | P0 | Ventas POS | tabla candidata: products; tabla candidata: serial_units; tabla candidata: warehouse_stocks |
| POS-04 | P0 | Ventas POS | tabla candidata: products; tabla candidata: serial_units; tabla candidata: warehouse_stocks |
| POS-05 | P0 | Ventas POS | tabla candidata: products; tabla candidata: serial_units; tabla candidata: warehouse_stocks |
| RT003-REVERSAL-QA | sandbox | Inventario anticipado | tabla candidata: advance_reversal_execution_items; tabla candidata: advance_reversal_executions |
| CAT-01 | P1 | Catálogo | tabla candidata: product_suppliers; tabla candidata: products |
| CAT-02 | P1 | Catálogo | tabla candidata: product_suppliers; tabla candidata: products |
| CAT-03 | P1 | Catálogo | tabla candidata: product_suppliers; tabla candidata: products |
| CAT-04 | P1 | Catálogo | tabla candidata: product_suppliers; tabla candidata: products |
| COM-COST-117 | P1 | Recepciones y costos | ruta matriz QA; tabla candidata: goods_receipt_items; tabla candidata: goods_receipts; tabla candidata: products; tabla candidata: receipt_cost_snapshots; tabla candidata: receipt_xml_sources; tabla candidata: warehouse_stocks |
| DASH-01 | P1 | Dashboard | tabla candidata: receipt_xml_sources; tabla candidata: serial_units |
| DASH-02 | P1 | Dashboard | tabla candidata: receipt_xml_sources; tabla candidata: serial_units |
| DASH-03 | P1 | Dashboard | tabla candidata: receipt_xml_sources; tabla candidata: serial_units |
| DASH-04 | P1 | Dashboard | tabla candidata: receipt_xml_sources; tabla candidata: serial_units |
| DASH-05 | P1 | Dashboard | tabla candidata: receipt_xml_sources; tabla candidata: serial_units |
| SALE-174 | P1 | Ventas y cuadratura | tabla candidata: warehouses |
