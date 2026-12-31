# GET /receipts

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| ACC-01 | P0 | Accesos | tabla candidata: users |
| ACC-02 | P0 | Accesos | tabla candidata: users |
| ACC-03 | P0 | Accesos | tabla candidata: users |
| ACC-04 | P0 | Accesos | tabla candidata: users |
| ACC-05 | P0 | Accesos | tabla candidata: users |
| ACC-RECOVERY-96 | P0 | Recuperación automática por correo | tabla candidata: users |
| COM-01 | P0 | Compras XML | ruta matriz QA; tabla candidata: goods_receipt_items; tabla candidata: goods_receipts |
| COM-02 | P0 | Compras XML | ruta matriz QA; tabla candidata: goods_receipt_items; tabla candidata: goods_receipts |
| COM-03 | P0 | Compras XML | ruta matriz QA; tabla candidata: goods_receipt_items; tabla candidata: goods_receipts |
| COM-04 | P0 | Compras XML | ruta matriz QA; tabla candidata: goods_receipt_items; tabla candidata: goods_receipts |
| COMMISSION-RETURNS | P0 | Comisiones | tabla candidata: users |
| COT-161 | P0 | Agenda comercial | tabla candidata: users |
| DBM-INTEGRATION | P0 | Gestor privado de migraciones | tabla candidata: users |
| COM-COST-117 | P1 | Recepciones y costos | ruta matriz QA; tabla candidata: goods_receipt_items; tabla candidata: goods_receipts; tabla candidata: receipt_cost_snapshots |
| SALE-174 | P1 | Ventas y cuadratura | tabla candidata: users |
| USR-NAME-136 | P1 | Usuarios e identidad | tabla candidata: users |
