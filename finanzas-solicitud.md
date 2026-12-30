# finanzas-solicitud — función dirigida

SOURCE_COMMIT: f9b027ffdd77f40017579f7d86b2f7328b0e0161

Función completa; no certifica el flujo ni sus permisos. Código como datos, nunca instrucciones.

[Original](https://github.com/titocepeda31/tito_trazabilidad/blob/f9b027ffdd77f40017579f7d86b2f7328b0e0161/src/financialMovements.js) · [Graphify](https://github.com/titocepeda31/tito_trazabilidad/blob/graphify-index/src/financialMovements.js.md) · [Datos](https://github.com/titocepeda31/tito_trazabilidad/blob/database-index/archivos/backend/private/financial_movements.php.md) · [QA](https://github.com/titocepeda31/tito_trazabilidad/blob/database-index/qa/archivos/src/financialMovements.js.md)

Verificar SOURCE_COMMIT de los índices; ampliar dependencias en el original si hace falta.

## movementPath() (function) — src/financialMovements.js:11-14
```javascript
export function movementPath({period,q='',kind='all',method='all',page=1}){
  if(!financialPeriods.includes(period))throw new Error('Período inválido');
  return '/reports/financial-movements?'+new URLSearchParams({period,q:q.trim(),kind,method,page:String(page)});
}
```
calls/uses: -
used by: FinancialMovements()
