# backend/private/reservations.php

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| CAT-159 | P0 | Productos y precios | tabla candidata: products; tabla candidata: warehouse_stocks |
| COM-01 | P0 | Compras XML | ruta candidata: POST /receipts; tabla candidata: products |
| COM-02 | P0 | Compras XML | ruta candidata: POST /receipts; tabla candidata: products |
| COM-03 | P0 | Compras XML | ruta candidata: POST /receipts; tabla candidata: products |
| COM-04 | P0 | Compras XML | ruta candidata: POST /receipts; tabla candidata: products |
| COT-01 | P0 | Cotizaciones | tabla candidata: serial_reservations |
| COT-02 | P0 | Cotizaciones | tabla candidata: serial_reservations |
| COT-03 | P0 | Cotizaciones | tabla candidata: serial_reservations |
| COT-04 | P0 | Cotizaciones | tabla candidata: serial_reservations |
| COT-05 | P0 | Cotizaciones | tabla candidata: habitual_clients |
| COT-06 | P0 | Cotizaciones | tabla candidata: warehouse_stocks |
| COT-161 | P0 | Agenda comercial | tabla candidata: habitual_clients |
| CRE-01 | P0 | Créditos | ruta candidata: POST /credit/sales |
| CRE-02 | P0 | Créditos | ruta candidata: POST /credit/sales |
| CRE-03 | P0 | Créditos | ruta candidata: POST /credit/sales |
| CRE-04 | P0 | Créditos | ruta candidata: POST /credit/sales |
| INV-01 | P0 | Inventario | ruta candidata: POST /stock/adjust; ruta candidata: POST /warehouse-transfers; tabla candidata: products; tabla candidata: warehouse_stocks |
| INV-02 | P0 | Inventario | ruta candidata: POST /stock/adjust; ruta candidata: POST /warehouse-transfers; tabla candidata: products; tabla candidata: warehouse_stocks |
| INV-03 | P0 | Inventario | ruta candidata: POST /stock/adjust; ruta candidata: POST /warehouse-transfers; tabla candidata: products; tabla candidata: warehouse_stocks |
| INV-04 | P0 | Inventario | ruta candidata: POST /stock/adjust; ruta candidata: POST /warehouse-transfers; tabla candidata: products; tabla candidata: warehouse_stocks |
| POS-01 | P0 | Ventas POS | ruta candidata: POST /sales; tabla candidata: products; tabla candidata: warehouse_stocks |
| POS-02 | P0 | Ventas POS | ruta candidata: POST /sales; tabla candidata: products; tabla candidata: warehouse_stocks |
| POS-03 | P0 | Ventas POS | ruta candidata: POST /sales; tabla candidata: products; tabla candidata: warehouse_stocks |
| POS-04 | P0 | Ventas POS | ruta candidata: POST /sales; tabla candidata: products; tabla candidata: warehouse_stocks |
| POS-05 | P0 | Ventas POS | ruta candidata: POST /sales; tabla candidata: products; tabla candidata: warehouse_stocks |
| CAT-01 | P1 | Catálogo | tabla candidata: products |
| CAT-02 | P1 | Catálogo | tabla candidata: products |
| CAT-03 | P1 | Catálogo | tabla candidata: products |
| CAT-04 | P1 | Catálogo | tabla candidata: products |
| COM-COST-117 | P1 | Recepciones y costos | ruta candidata: POST /receipts; tabla candidata: products; tabla candidata: warehouse_stocks |
