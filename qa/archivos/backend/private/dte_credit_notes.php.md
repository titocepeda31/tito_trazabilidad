# backend/private/dte_credit_notes.php

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| COMMISSION-RETURNS | P0 | Comisiones | tabla candidata: credit_accounts; tabla candidata: credit_adjustments; tabla candidata: customer_returns |
| COT-123 | P0 | Cotizaciones y pagos | tabla candidata: credit_accounts |
| CRE-01 | P0 | Créditos | tabla candidata: credit_accounts |
| CRE-02 | P0 | Créditos | tabla candidata: credit_accounts |
| CRE-03 | P0 | Créditos | tabla candidata: credit_accounts |
| CRE-04 | P0 | Créditos | tabla candidata: credit_accounts |
| CRE-144 | P0 | Cobranza | tabla candidata: credit_accounts |
| SALE-121 | P0 | Ventas e historial diario | tabla candidata: credit_accounts; tabla candidata: customer_returns; tabla candidata: dte_original_documents |
| DTE-01 | sandbox | Facturación | tabla candidata: dte_original_documents |
| DTE-02 | sandbox | Facturación | tabla candidata: dte_original_documents |
| DTE-03 | sandbox | Facturación | tabla candidata: dte_original_documents |
| DTE-04 | sandbox | Facturación | tabla candidata: dte_original_documents |
| DTE-05 | sandbox | Facturación | tabla candidata: dte_original_documents |
| DTE-AUTO-DEV | sandbox | Facturación | tabla candidata: customer_returns |
| RT003-REVERSAL-QA | sandbox | Inventario anticipado | tabla candidata: customer_returns |
| DEV-01 | P1 | Devoluciones y NC | tabla candidata: customer_returns; tabla candidata: dte_credit_note_drafts |
| DEV-02 | P1 | Devoluciones y NC | tabla candidata: customer_returns; tabla candidata: dte_credit_note_drafts |
| DEV-03 | P1 | Devoluciones y NC | tabla candidata: customer_returns; tabla candidata: dte_credit_note_drafts |
| DEV-04 | P1 | Devoluciones y NC | tabla candidata: customer_returns; tabla candidata: dte_credit_note_drafts |
| SALE-174 | P1 | Ventas y cuadratura | tabla candidata: credit_accounts |
