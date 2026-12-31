# backend/private/mixed_refunds.php

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| COMMISSION-RETURNS | P0 | Comisiones | tabla candidata: customer_returns |
| COT-123 | P0 | Cotizaciones y pagos | tabla candidata: sale_payment_lines |
| CRE-144 | P0 | Cobranza | tabla candidata: sale_payment_lines |
| RT011-UI-RELEASE | P0 | Pagos mixtos | tabla candidata: sale_payment_lines |
| SALE-121 | P0 | Ventas e historial diario | tabla candidata: customer_returns |
| DTE-AUTO-DEV | sandbox | Facturación | tabla candidata: customer_returns |
| RT003-REVERSAL-QA | sandbox | Inventario anticipado | tabla candidata: customer_returns |
| DEV-01 | P1 | Devoluciones y NC | tabla candidata: customer_returns; tabla candidata: sale_refund_lines |
| DEV-02 | P1 | Devoluciones y NC | tabla candidata: customer_returns; tabla candidata: sale_refund_lines |
| DEV-03 | P1 | Devoluciones y NC | tabla candidata: customer_returns; tabla candidata: sale_refund_lines |
| DEV-04 | P1 | Devoluciones y NC | tabla candidata: customer_returns; tabla candidata: sale_refund_lines |
| SALE-174 | P1 | Ventas y cuadratura | tabla candidata: sale_payment_lines |
