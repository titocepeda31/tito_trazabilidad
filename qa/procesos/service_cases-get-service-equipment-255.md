# GET /service/equipment

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| CAT-159 | P0 | Productos y precios | tabla candidata: products |
| COM-01 | P0 | Compras XML | tabla candidata: products |
| COM-02 | P0 | Compras XML | tabla candidata: products |
| COM-03 | P0 | Compras XML | tabla candidata: products |
| COM-04 | P0 | Compras XML | tabla candidata: products |
| COMMISSION-RETURNS | P0 | Comisiones | tabla candidata: sales |
| COT-05 | P0 | Cotizaciones | tabla candidata: habitual_clients |
| COT-06 | P0 | Cotizaciones | tabla candidata: sales |
| COT-123 | P0 | Cotizaciones y pagos | tabla candidata: sales |
| COT-161 | P0 | Agenda comercial | tabla candidata: habitual_clients |
| INV-01 | P0 | Inventario | tabla candidata: products; tabla candidata: serial_units |
| INV-02 | P0 | Inventario | tabla candidata: products; tabla candidata: serial_units |
| INV-03 | P0 | Inventario | tabla candidata: products; tabla candidata: serial_units |
| INV-04 | P0 | Inventario | tabla candidata: products; tabla candidata: serial_units |
| POS-01 | P0 | Ventas POS | tabla candidata: products; tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| POS-02 | P0 | Ventas POS | tabla candidata: products; tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| POS-03 | P0 | Ventas POS | tabla candidata: products; tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| POS-04 | P0 | Ventas POS | tabla candidata: products; tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| POS-05 | P0 | Ventas POS | tabla candidata: products; tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| SALE-121 | P0 | Ventas e historial diario | tabla candidata: sale_items; tabla candidata: sales |
| DTE-AUTO-DEV | sandbox | Facturación | tabla candidata: sales |
| RT003-REVERSAL-QA | sandbox | Inventario anticipado | tabla candidata: sale_warranty_coverages; tabla candidata: serial_sale_reversals |
| CAT-01 | P1 | Catálogo | tabla candidata: products |
| CAT-02 | P1 | Catálogo | tabla candidata: products |
| CAT-03 | P1 | Catálogo | tabla candidata: products |
| CAT-04 | P1 | Catálogo | tabla candidata: products |
| COM-COST-117 | P1 | Recepciones y costos | tabla candidata: products |
| DASH-01 | P1 | Dashboard | tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| DASH-02 | P1 | Dashboard | tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| DASH-03 | P1 | Dashboard | tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| DASH-04 | P1 | Dashboard | tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| DASH-05 | P1 | Dashboard | tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| GAR-01 | P1 | Garantías | tabla candidata: sale_warranty_coverages; tabla candidata: service_cases |
| GAR-02 | P1 | Garantías | tabla candidata: sale_warranty_coverages; tabla candidata: service_cases |
| GAR-03 | P1 | Garantías | tabla candidata: sale_warranty_coverages; tabla candidata: service_cases |
| GAR-04 | P1 | Garantías | tabla candidata: sale_warranty_coverages; tabla candidata: service_cases |
| SALE-174 | P1 | Ventas y cuadratura | tabla candidata: sales; tabla candidata: warehouses |
