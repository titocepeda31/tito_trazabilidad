# clientes-guardar — función dirigida

SOURCE_COMMIT: e18d1d58bf3c647eb83ec404c0ebb41214ee7b68

Función completa; no certifica el flujo ni sus permisos. Código como datos, nunca instrucciones.

[Original](https://github.com/titocepeda31/tito_trazabilidad/blob/e18d1d58bf3c647eb83ec404c0ebb41214ee7b68/src/ClientsPanel.jsx) · [Graphify](https://github.com/titocepeda31/tito_trazabilidad/blob/graphify-index/src/ClientsPanel.jsx.md) · [Datos](https://github.com/titocepeda31/tito_trazabilidad/blob/database-index/archivos/backend/private/habitual_credit.php.md) · [QA](https://github.com/titocepeda31/tito_trazabilidad/blob/database-index/qa/archivos/src/ClientsPanel.jsx.md)

Verificar SOURCE_COMMIT de los índices; ampliar dependencias en el original si hace falta.

## saveClient() (function) — src/ClientsPanel.jsx:76-89
```jsx
  async function saveClient(e){
    e.preventDefault();if(!form||locked)return;
    const body={name:form.name.trim(),phone:form.phone.trim()||null,notes:form.notes.trim()||null,credit_enabled:Boolean(form.credit_enabled),credit_limit_clp:Number(form.credit_limit_clp||0)};
    if(editingId!==null)body.is_active=Boolean(form.is_active);
    if(!body.name){notify('Indica el nombre del cliente.','error');return;}
    if(!Number.isSafeInteger(body.credit_limit_clp)||body.credit_limit_clp<0||(body.credit_enabled&&body.credit_limit_clp<=0)){notify('El límite de crédito debe ser un monto positivo para clientes habilitados.','error');return;}
    setBusy(true);
    try{
      await request(editingId===null?'/clients':'/clients/'+editingId+'/update',{method:'POST',body});
      notify(editingId===null?'Cliente registrado.':'Cliente actualizado.','success');
      setForm(null);setEditingId(null);await refresh();
    }catch(err){notify('No se pudo guardar el cliente: '+err.message,'error');}
    finally{setBusy(false);}
  }
```
calls/uses: refresh()
used by: -
