# finanzas-coherencia — función dirigida

SOURCE_COMMIT: e18d1d58bf3c647eb83ec404c0ebb41214ee7b68

Función completa; no certifica el flujo ni sus permisos. Código como datos, nunca instrucciones.

[Original](https://github.com/titocepeda31/tito_trazabilidad/blob/e18d1d58bf3c647eb83ec404c0ebb41214ee7b68/src/financialMovements.js) · [Graphify](https://github.com/titocepeda31/tito_trazabilidad/blob/graphify-index/src/financialMovements.js.md) · [Datos](https://github.com/titocepeda31/tito_trazabilidad/blob/database-index/archivos/backend/private/financial_movements.php.md) · [QA](https://github.com/titocepeda31/tito_trazabilidad/blob/database-index/qa/archivos/src/financialMovements.js.md)

Verificar SOURCE_COMMIT de los índices; ampliar dependencias en el original si hace falta.

## validateMovementWindow() (function) — src/financialMovements.js:15-22
```javascript
export function validateMovementWindow(result,summary){
  if(!result||result.scope!==summary.scope||!Array.isArray(result.movements)||!result.totals||
    (result.window_start_local??null)!==(summary.window_start_local??null)||
    (result.window_end_local??null)!==(summary.window_end_local??null)){
    throw new Error('Cambió el período o la API no confirmó los movimientos. Actualiza el resumen.');
  }
  return result;
}
```
calls/uses: -
used by: FinancialMovements()
