# backend/private/credit_cheques.php

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| ACC-01 | P0 | Accesos | tabla candidata: users |
| ACC-02 | P0 | Accesos | tabla candidata: users |
| ACC-03 | P0 | Accesos | tabla candidata: users |
| ACC-04 | P0 | Accesos | tabla candidata: users |
| ACC-05 | P0 | Accesos | tabla candidata: users |
| ACC-RECOVERY-96 | P0 | Recuperación automática por correo | tabla candidata: users |
| COMMISSION-RETURNS | P0 | Comisiones | tabla candidata: users |
| COT-123 | P0 | Cotizaciones y pagos | tabla candidata: credit_payments |
| COT-161 | P0 | Agenda comercial | tabla candidata: users |
| CRE-01 | P0 | Créditos | tabla candidata: credit_payments |
| CRE-02 | P0 | Créditos | tabla candidata: credit_payments |
| CRE-03 | P0 | Créditos | tabla candidata: credit_payments |
| CRE-04 | P0 | Créditos | tabla candidata: credit_payments |
| CRE-144 | P0 | Cobranza | tabla candidata: credit_payments |
| DBM-INTEGRATION | P0 | Gestor privado de migraciones | tabla candidata: users |
| RT014-01 | P0 | Transferencias múltiples | tabla candidata: credit_payments |
| RT014-02 | P0 | Transferencias múltiples | tabla candidata: credit_payments |
| RT014-03 | P0 | Transferencias múltiples | tabla candidata: credit_payments |
| RT014-04 | P0 | Transferencias múltiples | tabla candidata: credit_payments |
| BAN-01 | P1 | Conciliación | tabla candidata: bank_reconciliation_matches |
| BAN-02 | P1 | Conciliación | tabla candidata: bank_reconciliation_matches |
| BAN-03 | P1 | Conciliación | tabla candidata: bank_reconciliation_matches |
| BAN-04 | P1 | Conciliación | tabla candidata: bank_reconciliation_matches |
| SALE-174 | P1 | Ventas y cuadratura | tabla candidata: credit_cheque_collections; tabla candidata: credit_payments; tabla candidata: users |
| USR-NAME-136 | P1 | Usuarios e identidad | tabla candidata: users |
