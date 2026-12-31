# POST /products/import

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| CAT-159 | P0 | Productos y precios | tabla candidata: product_commercial_prices; tabla candidata: products; tabla candidata: warehouse_stocks |
| COM-01 | P0 | Compras XML | tabla candidata: products |
| COM-02 | P0 | Compras XML | tabla candidata: products |
| COM-03 | P0 | Compras XML | tabla candidata: products |
| COM-04 | P0 | Compras XML | tabla candidata: products |
| COMMISSION-RETURNS | P0 | Comisiones | tabla candidata: advance_reversal_executions |
| COT-01 | P0 | Cotizaciones | tabla candidata: serial_reservations |
| COT-02 | P0 | Cotizaciones | tabla candidata: serial_reservations |
| COT-03 | P0 | Cotizaciones | tabla candidata: serial_reservations |
| COT-04 | P0 | Cotizaciones | tabla candidata: serial_reservations |
| COT-06 | P0 | Cotizaciones | tabla candidata: warehouse_stocks |
| INV-01 | P0 | Inventario | tabla candidata: products; tabla candidata: warehouse_stocks |
| INV-02 | P0 | Inventario | tabla candidata: products; tabla candidata: warehouse_stocks |
| INV-03 | P0 | Inventario | tabla candidata: products; tabla candidata: warehouse_stocks |
| INV-04 | P0 | Inventario | tabla candidata: products; tabla candidata: warehouse_stocks |
| POS-01 | P0 | Ventas POS | tabla candidata: products; tabla candidata: warehouse_stocks |
| POS-02 | P0 | Ventas POS | tabla candidata: products; tabla candidata: warehouse_stocks |
| POS-03 | P0 | Ventas POS | tabla candidata: products; tabla candidata: warehouse_stocks |
| POS-04 | P0 | Ventas POS | tabla candidata: products; tabla candidata: warehouse_stocks |
| POS-05 | P0 | Ventas POS | tabla candidata: products; tabla candidata: warehouse_stocks |
| RT003-REVERSAL-QA | sandbox | Inventario anticipado | tabla candidata: advance_reversal_execution_items; tabla candidata: advance_reversal_executions |
| CAT-01 | P1 | Catálogo | tabla candidata: products |
| CAT-02 | P1 | Catálogo | tabla candidata: products |
| CAT-03 | P1 | Catálogo | tabla candidata: products |
| CAT-04 | P1 | Catálogo | tabla candidata: products |
| COM-COST-117 | P1 | Recepciones y costos | tabla candidata: products; tabla candidata: warehouse_stocks |
| SALE-174 | P1 | Ventas y cuadratura | tabla candidata: warehouses |
| DTE-UI-165 | UI | Documentos tributarios: navegación | tabla candidata: dte_config_versions |
