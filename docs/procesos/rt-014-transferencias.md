# RT-014 — Transferencias múltiples
Fuente: backend/private/bank_transfers.php, bank_transfer_allocations.php y backend/tests/bank_transfer_allocations_test.php, rama main consultada 2026-12-19. PR #36. Estado: escrituras deshabilitadas (bankTransferOperationalEnabled devuelve false). No certificación funcional.
## Flujo
Clientes → Transferencias (nombre referenciado por backend; componente frontend pendiente de verificar).
Cartola bancaria → registro de depósito → simulación → imputación a cuentas → consulta de saldo → eventual reversión.
## API
Rutas relativas al grupo Slim; prefijo de montaje pendiente de verificar. Administrador y empresa autenticada para rutas de crédito.
| Método y ruta | Entradas | Resultado |
|---|---|---|
| GET /sales/bank-transfer-settings | — | reference_ready, reference_required |
| GET /credit/bank-transfers | page, pending (0/1) | ready, enabled, transfers, total, summary |
| GET /credit/bank-transfers/{id} | id | transfer, allocations |
| POST /credit/bank-transfers/preview | client_id, amount_clp, items [{account_id,amount_clp}], transfer_id opcional | preview_only, allocations, applied_clp, remaining_clp |
| POST /credit/bank-transfers | request_id, client_id, bank_entry_id, bank_account_key, bank_reference, amount_clp, received_on, bank_confirmed | transfer_id, remaining_clp |
| POST /credit/bank-transfers/{id}/allocations | request_id, items | batch_id, applied_clp, remaining_clp |
| POST /credit/bank-transfers/{id}/allocations/{allocation_id}/reverse | request_id, reason | allocation_id, reversed_clp, balance_clp, remaining_clp |
## Matriz SQL
R=SELECT, C=INSERT, U=UPDATE. Incluye SQL directo y consultas explícitas de helpers locales; dependencias transitivas adicionales pendientes.
| Tabla | Registro | Simulación | Imputación | Reversa | Consultas |
|---|---|---|---|---|---|
| bank_transfer_receipts | R/C | R si id | R | R | R |
| bank_transfer_batches | — | — | R/C | — | — |
| bank_transfer_allocations | R | R si id | R/C | R/U | R |
| credit_payments | R | R si id | R/C | R | R |
| habitual_clients | R | — | — | — | R |
| bank_statement_entries | R | — | — | — | — |
| bank_reconciliation_matches | R | — | — | R | — |
| bank_card_settlements | R | — | — | — | — |
| credit_adjustments | — | — | R | R | — |
| credit_refunds | — | — | R | R | — |
| quote_advance_movements | R | — | — | — | — |
| sale_payment_lines | R | — | — | — | — |
| sales | R | — | — | — | — |
| credit_accounts | R | helper | helper | helper | R |
| bank_transfer_sale_references | R | — | — | — | — |
| credit_cheque_collections | R condicional | — | — | — | — |
| information_schema.COLUMNS | R | R condicional | R | R | R |
No DELETE en estas rutas. Reversa conserva el pago original y marca la imputación revertida.
## Reglas y funciones
bankTransferAllocationPlan valida montos enteros, saldo del depósito y deuda por cuenta. bankTransferItems ordena y rechaza cuentas repetidas. bankTransferApplied suma pagos activos. bankTransferReceiptParse exige depósito confirmado. bankTransferAccountKey resuelve alias configurados por empresa. bankTransferAssertNoHistoricalReference y bankTransferAssertNoAmbiguousLegacyAmount bloquean duplicados y cobros ambiguos.
originLockCompany, titoCreditAccountLock, titoCreditTotals, creditMixedPieRead, bankReconReady y bankCardReady son dependencias externas a esta ficha; revisar sus SQL antes de declarar mapa completo.
Simulación abre transacción y hace rollback; escrituras usan transacción y bloqueo por empresa, identificador de solicitud y hash para idempotencia. No genera movimiento de caja en imputación. Reversa no devuelve dinero al banco. Cuentas con pie mixto no habilitadas; ajustes/reembolsos restringidos en escritura. Errores 404, 409, 422 y 503 según validación. Escrituras actualmente responden 409 antes de operar.
## QA
Prueba unitaria existente: backend/tests/bank_transfer_allocations_test.php. Ejecución histórica aprobada: https://github.com/titocepeda31/tito_trazabilidad/actions/runs/49951634844 (no prueba nueva).
Pendiente: comprobar SQL 100 en entorno desechable, registro contra cartola, imputación 550000 a deudas 300000/200000/150000 dejando deuda 100000, remanente, idempotencia persistente, aislamiento, concurrencia, rollback, reversa y regresión de ventas. No activar producción hasta validar.
