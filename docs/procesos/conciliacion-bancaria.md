# Conciliación bancaria
Fuentes main 2026-12-19: backend/private/bank_reconciliation.php, bank_card_settlements.php, bank_statement_import.php. Ficha parcial.
## Flujo
Registrar o importar cartola → consultar movimientos comerciales del mes (opcional mes anterior) → comparar monto, sentido y referencia → conciliar individualmente o agrupar liquidación de tarjeta → revertir vínculo si corresponde, conservando historial.
## API y tablas
R lectura, C inserción, U actualización. Rutas relativas al grupo Slim.
| Ruta | Tablas directas y helpers |
|---|---|
| GET /reports/bank-reconciliation | bankReconLoad, bankReconSources, bankCardHistory; fuentes y cartola R; rollback de consulta |
| POST /reports/bank-reconciliation/entries | bank_statement_entries R/C |
| POST /reports/bank-reconciliation/match | bank_reconciliation_matches R/C; fuentes y cartola R mediante helpers |
| POST /reports/bank-reconciliation/reverse | bank_reconciliation_matches R/U |
| POST /reports/bank-reconciliation/card-settlement | bank_card_settlements R/C; bank_card_settlement_lines C; fuentes y cartola R |
| POST /reports/bank-reconciliation/card-settlement-reverse | bank_card_settlements R/U; bank_card_settlement_lines U |
| POST /reports/bank-reconciliation/import/preview | bank_statement_entries R; rollback |
| POST /reports/bank-reconciliation/import/commit | bank_statement_entries R/C |
## Fuentes de conciliación
bankReconSources consulta sales, credit_accounts, credit_payments, credit_cheque_collections, quote_advance_movements, customer_returns, sale_payment_lines, sale_refund_lines, bank_transfer_sale_references, bank_transfer_allocations y bank_transfer_receipts. No confundir conciliación con cobro o creación de venta.
## Controles
Todas las rutas revisadas requieren adminOnly. Bloqueo de empresa, transacción, idempotencia request_id/hash y rollback. Cartola manual: cuenta, referencia, fecha, sentido in/out, monto, nota. Referencia única por cuenta/empresa. Conciliación individual exige fuente y cartola disponibles, sentido y monto exactos; comisión solo para ingreso tarjeta, menor al monto. Referencia de venta por transferencia debe coincidir cuando registrada. RT014 reserva entrada para recibo correspondiente, no permitir otra fuente. Reversa conserva motivo, actor y fecha; libera active_slot, no elimina registros.
## Liquidación de tarjetas
2 a 100 cobros elegibles; bruto menos comisión debe coincidir exactamente con depósito. No admitir cobro repetido, anulado, posterior al depósito o ya conciliado. Cabecera y líneas se guardan juntas; reversa desactiva ambas. Ejemplo ilustrativo: 100000 + 150000 - 5000 = 245000 CLP.
## Importación
1 a 500 filas por lote, fecha dentro del mes, referencias y UUID no repetidos. Preview no persiste. Commit exige preview_hash y revalida conflictos; lote atómico. Límites observados: 2000 fuentes/cartola por mes y 4000 coincidencias históricas en carga; requiere paginación si supera. SQL 047 conciliación, 048 liquidaciones, 094/095 componentes mixtos, 100 fuentes RT014.
## QA pendiente
Importación duplicada/conflicto, reversa, comisión, pagos mixtos, transferencia RT014 reservada, meses cruzados, concurrencia, aislamiento, rollback y límites. Frontend, esquema desplegado y dependencias transitivas no verificados. No nuevas pruebas ni cambios funcionales.
