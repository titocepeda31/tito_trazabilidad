# sale_payment_lines

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| COT-123 | P0 | Cotizaciones y pagos | tabla matriz QA |
| CRE-01 | P0 | Créditos | ruta candidata: POST /credit/sales |
| CRE-02 | P0 | Créditos | ruta candidata: POST /credit/sales |
| CRE-03 | P0 | Créditos | ruta candidata: POST /credit/sales |
| CRE-04 | P0 | Créditos | ruta candidata: POST /credit/sales |
| CRE-144 | P0 | Cobranza | tabla matriz QA |
| POS-01 | P0 | Ventas POS | ruta candidata: POST /sales |
| POS-02 | P0 | Ventas POS | ruta candidata: POST /sales |
| POS-03 | P0 | Ventas POS | ruta candidata: POST /sales |
| POS-04 | P0 | Ventas POS | ruta candidata: POST /sales |
| POS-05 | P0 | Ventas POS | ruta candidata: POST /sales |
| RT011-UI-RELEASE | P0 | Pagos mixtos | tabla matriz QA |
| RT014-01 | P0 | Transferencias múltiples | ruta candidata: POST /credit/bank-transfers |
| RT014-02 | P0 | Transferencias múltiples | ruta candidata: POST /credit/bank-transfers |
| RT014-03 | P0 | Transferencias múltiples | ruta candidata: POST /credit/bank-transfers |
| RT014-04 | P0 | Transferencias múltiples | ruta candidata: POST /credit/bank-transfers |
| DTE-01 | sandbox | Facturación | ruta candidata: POST /dte/documents |
| DTE-02 | sandbox | Facturación | ruta candidata: POST /dte/documents |
| DTE-03 | sandbox | Facturación | ruta candidata: POST /dte/documents |
| DTE-04 | sandbox | Facturación | ruta candidata: POST /dte/documents |
| DTE-05 | sandbox | Facturación | ruta candidata: POST /dte/documents |
| BAN-01 | P1 | Conciliación | ruta candidata: GET /reports/bank-reconciliation |
| BAN-02 | P1 | Conciliación | ruta candidata: GET /reports/bank-reconciliation |
| BAN-03 | P1 | Conciliación | ruta candidata: GET /reports/bank-reconciliation |
| BAN-04 | P1 | Conciliación | ruta candidata: GET /reports/bank-reconciliation |
| SALE-174 | P1 | Ventas y cuadratura | tabla matriz QA |
| DTE-UI-165 | UI | Documentos tributarios: navegación | ruta candidata: POST /dte/documents |
