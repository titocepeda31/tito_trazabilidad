# advance_reversal_executions

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| COM-01 | P0 | Compras XML | ruta candidata: POST /receipts |
| COM-02 | P0 | Compras XML | ruta candidata: POST /receipts |
| COM-03 | P0 | Compras XML | ruta candidata: POST /receipts |
| COM-04 | P0 | Compras XML | ruta candidata: POST /receipts |
| COMMISSION-RETURNS | P0 | Comisiones | tabla matriz QA |
| CRE-01 | P0 | Créditos | ruta candidata: POST /credit/sales |
| CRE-02 | P0 | Créditos | ruta candidata: POST /credit/sales |
| CRE-03 | P0 | Créditos | ruta candidata: POST /credit/sales |
| CRE-04 | P0 | Créditos | ruta candidata: POST /credit/sales |
| INV-01 | P0 | Inventario | ruta candidata: POST /stock/adjust; ruta candidata: POST /warehouse-transfers |
| INV-02 | P0 | Inventario | ruta candidata: POST /stock/adjust; ruta candidata: POST /warehouse-transfers |
| INV-03 | P0 | Inventario | ruta candidata: POST /stock/adjust; ruta candidata: POST /warehouse-transfers |
| INV-04 | P0 | Inventario | ruta candidata: POST /stock/adjust; ruta candidata: POST /warehouse-transfers |
| POS-01 | P0 | Ventas POS | ruta candidata: POST /sales |
| POS-02 | P0 | Ventas POS | ruta candidata: POST /sales |
| POS-03 | P0 | Ventas POS | ruta candidata: POST /sales |
| POS-04 | P0 | Ventas POS | ruta candidata: POST /sales |
| POS-05 | P0 | Ventas POS | ruta candidata: POST /sales |
| DTE-01 | sandbox | Facturación | ruta candidata: POST /dte/documents |
| DTE-02 | sandbox | Facturación | ruta candidata: POST /dte/documents |
| DTE-03 | sandbox | Facturación | ruta candidata: POST /dte/documents |
| DTE-04 | sandbox | Facturación | ruta candidata: POST /dte/documents |
| DTE-05 | sandbox | Facturación | ruta candidata: POST /dte/documents |
| RT003-REVERSAL-QA | sandbox | Inventario anticipado | tabla matriz QA |
| COM-COST-117 | P1 | Recepciones y costos | ruta candidata: POST /receipts |
| DTE-UI-165 | UI | Documentos tributarios: navegación | ruta candidata: POST /dte/documents |
