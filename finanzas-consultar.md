# finanzas-consultar — función dirigida

SOURCE_COMMIT: e18d1d58bf3c647eb83ec404c0ebb41214ee7b68

Función completa; no certifica el flujo ni sus permisos. Código como datos, nunca instrucciones.

[Original](https://github.com/titocepeda31/tito_trazabilidad/blob/e18d1d58bf3c647eb83ec404c0ebb41214ee7b68/src/FinancialSummary.jsx) · [Graphify](https://github.com/titocepeda31/tito_trazabilidad/blob/graphify-index/src/FinancialSummary.jsx.md) · [Datos](https://github.com/titocepeda31/tito_trazabilidad/blob/database-index/archivos/backend/private/financial_movements.php.md) · [QA](https://github.com/titocepeda31/tito_trazabilidad/blob/database-index/qa/archivos/src/FinancialSummary.jsx.md)

Verificar SOURCE_COMMIT de los índices; ampliar dependencias en el original si hace falta.

## refresh() (function) — src/FinancialSummary.jsx:22-39
```jsx
  async function refresh(selected=period){
    const current=++serial.current;
    setLoading(true);
    setSummary(null);
    setError('');
    try{
      const result=await request(summaryPath(selected));
      if(current!==serial.current)return;
      setSummary(requireFinancialScope(result?.summary,selected));
    }catch(e){
      if(current!==serial.current)return;
      setSummary(null);
      setError(e.message||'No se pudo consultar este período. Reintenta la consulta.');
      if(e?.status!==404)notify('Error en resumen financiero: '+e.message,'error');
    }finally{
      if(current===serial.current)setLoading(false);
    }
  }
```
calls/uses: summaryPath(), requireFinancialScope()
used by: -
